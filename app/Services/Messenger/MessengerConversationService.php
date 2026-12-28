<?php

namespace App\Services\Messenger;

use App\Events\Messenger\ConversationUpdated;
use App\Models\CompanyMaster;
use App\Models\MessengerConversation;
use App\Models\MessengerGroupPermission;
use App\Models\MessengerMessage;
use App\Models\MessengerParticipant;
use App\Models\MessengerReadState;
use App\Models\MessengerTicketLink;
use App\Models\MessengerUserPreference;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MessengerConversationService
{
    public function __construct(
        private readonly MessengerAccessService $access,
        private readonly MessengerAuditService $audit,
        private readonly MessengerPreferenceService $preferences,
        private readonly MessengerPresenceService $presence,
        private readonly MessengerMessageService $messages,
    ) {}

    public function listForUser(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);

        $query = MessengerConversation::query()
            ->select('messenger_conversations.*', 'mp.role as participant_role')
            ->join('messenger_participants as mp', function ($join) use ($user): void {
                $join->on('mp.conversation_id', '=', 'messenger_conversations.id')
                    ->where('mp.app_user_id', '=', $user->id)
                    ->where('mp.status', '=', MessengerParticipant::STATUS_ACTIVE);
            })
            ->where('messenger_conversations.status', '!=', MessengerConversation::STATUS_DELETED)
            ->with([
                'participants' => fn ($q) => $q->where('status', MessengerParticipant::STATUS_ACTIVE)->with('user:id,name,email,user_name,avatar_path,updated_at'),
            ])
            ->withCount([
                'participants as participant_count' => fn ($q) => $q->where('status', MessengerParticipant::STATUS_ACTIVE),
            ]);

        if (! empty($filters['type'])) {
            $query->where('messenger_conversations.type', $filters['type']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('messenger_conversations.status', (int) $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($search, $user): void {
                $q->where('messenger_conversations.title', 'like', '%'.$search.'%')
                    ->orWhere('messenger_conversations.ticket_reference', 'like', '%'.$search.'%')
                    ->orWhereExists(function ($sub) use ($search, $user): void {
                        $sub->select(DB::raw(1))
                            ->from('messenger_participants as mp2')
                            ->join('users', 'users.id', '=', 'mp2.app_user_id')
                            ->whereColumn('mp2.conversation_id', 'messenger_conversations.id')
                            ->where('mp2.status', MessengerParticipant::STATUS_ACTIVE)
                            ->where('mp2.app_user_id', '!=', $user->id)
                            ->where(function ($uq) use ($search): void {
                                $uq->where('users.name', 'like', '%'.$search.'%')
                                    ->orWhere('users.email', 'like', '%'.$search.'%')
                                    ->orWhere('users.user_name', 'like', '%'.$search.'%');
                            });
                    });
            });
        }

        $query->orderByDesc('messenger_conversations.last_message_at')
            ->orderByDesc('messenger_conversations.id');

        $paginator = $query->paginate($perPage);

        $conversationIds = $paginator->getCollection()->pluck('id')->all();
        $presence = $this->presence->detailsFor(
            $paginator->getCollection()
                ->flatMap(fn (MessengerConversation $conversation) => $conversation->participants->pluck('app_user_id'))
                ->all()
        );
        $readStates = MessengerReadState::query()
            ->where('app_user_id', $user->id)
            ->whereIn('conversation_id', $conversationIds)
            ->get()
            ->keyBy('conversation_id');

        $lastMessages = MessengerMessage::query()
            ->whereIn('id', function ($sub) use ($conversationIds): void {
                $sub->selectRaw('MAX(id)')
                    ->from('messenger_messages')
                    ->whereIn('conversation_id', $conversationIds)
                    ->groupBy('conversation_id');
            })
            ->with('sender:id,name,user_name')
            ->get()
            ->keyBy('conversation_id');

        $preferences = MessengerUserPreference::query()
            ->where('app_user_id', $user->id)
            ->whereIn('conversation_id', $conversationIds)
            ->whereIn('preference_key', ['pinned', 'wallpaper'])
            ->get();

        $prefMap = [];
        foreach ($preferences as $pref) {
            $prefMap[(int) $pref->conversation_id][$pref->preference_key] = $pref->value;
        }

        $groupWallpapers = $this->preferences->groupWallpapersFor($conversationIds);

        $paginator->getCollection()->transform(function (MessengerConversation $conversation) use ($readStates, $lastMessages, $user, $prefMap, $groupWallpapers, $presence): array {
            return $this->serializeConversationListItem(
                $conversation,
                $user,
                $readStates->get($conversation->id),
                $lastMessages->get($conversation->id),
                $prefMap[(int) $conversation->id] ?? [],
                $groupWallpapers[(int) $conversation->id] ?? null,
                $presence,
            );
        });

        return $paginator;
    }

    public function createDm(User $user, int $targetUserId): MessengerConversation
    {
        if ($targetUserId === (int) $user->id) {
            throw ValidationException::withMessages(['user_id' => 'You cannot create a DM with yourself.']);
        }

        $target = User::query()->whereKey($targetUserId)->firstOrFail();
        if (! $target->isActive()) {
            throw ValidationException::withMessages(['user_id' => 'Target user is inactive.']);
        }

        return DB::transaction(function () use ($user, $target): MessengerConversation {
            $existing = MessengerConversation::query()
                ->where('type', 'dm')
                ->where('status', '!=', MessengerConversation::STATUS_DELETED)
                ->whereHas('participants', fn ($q) => $q->where('app_user_id', $user->id)->where('status', MessengerParticipant::STATUS_ACTIVE))
                ->whereHas('participants', fn ($q) => $q->where('app_user_id', $target->id)->where('status', MessengerParticipant::STATUS_ACTIVE))
                ->withCount('participants')
                ->lockForUpdate()
                ->get()
                ->first(fn (MessengerConversation $c) => (int) $c->participants_count === 2);

            if ($existing) {
                return $existing->fresh(['participants.user:id,name,email,avatar_path,updated_at']);
            }

            $conversation = MessengerConversation::create([
                'type' => 'dm',
                'status' => MessengerConversation::STATUS_ACTIVE,
                'owner_user_id' => $user->id,
                'version' => 1,
            ]);

            $this->createParticipant($conversation, $user->id, 'owner', $user->id);
            $this->createParticipant($conversation, (int) $target->id, 'member', $user->id);
            $this->ensureReadState($conversation->id, $user->id);
            $this->ensureReadState($conversation->id, (int) $target->id);

            $this->audit->log($user, 'messenger.conversation.dm_created', 'success', 'conversation', $conversation->id, null, [
                'target_user_id' => $target->id,
            ]);

            $fresh = $conversation->fresh(['participants.user:id,name,email,avatar_path,updated_at']);
            $this->broadcastUpdate($fresh, 'created');

            return $fresh;
        });
    }

    public function createGroup(User $user, array $data): MessengerConversation
    {
        $participantIds = collect($data['participant_ids'] ?? [])
            ->filter(fn ($id) => (int) $id !== (int) $user->id)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $users = User::query()->whereIn('id', $participantIds)->get()->keyBy('id');
        foreach ($participantIds as $id) {
            $target = $users->get($id);
            if (! $target || ! $target->isActive()) {
                throw ValidationException::withMessages(['participant_ids' => "User {$id} is invalid or inactive."]);
            }
        }

        $conversation = DB::transaction(function () use ($user, $data, $participantIds): MessengerConversation {
            $title = trim((string) ($data['title'] ?? ''));
            if ($title === '') {
                $title = $this->defaultGroupTitle($user);
            }

            $conversation = MessengerConversation::create([
                'type' => 'group',
                'title' => $title,
                'description' => $data['description'] ?? null,
                'status' => MessengerConversation::STATUS_ACTIVE,
                'owner_user_id' => $user->id,
                'version' => 1,
            ]);

            $this->createParticipant($conversation, $user->id, 'owner', $user->id);
            $this->ensureReadState($conversation->id, $user->id);
            foreach ($participantIds as $participantId) {
                $this->createParticipant($conversation, $participantId, 'member', $user->id);
                $this->ensureReadState($conversation->id, $participantId);
            }

            $this->seedDefaultGroupPermissions($conversation, $user);

            $this->audit->log($user, 'messenger.conversation.group_created', 'success', 'conversation', $conversation->id, null, [
                'participant_count' => $participantIds->count() + 1,
            ]);

            // A system event makes the new group appear at the top of every
            // member's list with an unread badge. Without it a freshly created
            // group has no last activity and silently sinks to the bottom.
            $this->messages->createSystemMessage(
                $conversation,
                $user,
                'group_created',
                sprintf('%s created the group.', $user->name),
            );

            return $conversation->fresh(['participants.user:id,name,email,user_name,avatar_path,updated_at', 'groupPermissions']);
        });

        $this->broadcastUpdate($conversation, 'created');

        return $conversation;
    }

    public function createSaved(User $user): MessengerConversation
    {
        return DB::transaction(function () use ($user): MessengerConversation {
            $existing = MessengerConversation::query()
                ->where('type', 'saved')
                ->where('saved_owner_key', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ((int) $existing->status === MessengerConversation::STATUS_DELETED) {
                    $existing->update(['status' => MessengerConversation::STATUS_ACTIVE]);
                }

                return $existing->fresh(['participants.user:id,name,email,avatar_path,updated_at']);
            }

            $conversation = MessengerConversation::create([
                'type' => 'saved',
                'title' => 'Saved Messages',
                'status' => MessengerConversation::STATUS_ACTIVE,
                'owner_user_id' => $user->id,
                'saved_owner_key' => $user->id,
                'version' => 1,
            ]);

            $this->createParticipant($conversation, $user->id, 'owner', $user->id);
            $this->ensureReadState($conversation->id, $user->id);

            $this->audit->log($user, 'messenger.conversation.saved_created', 'success', 'conversation', $conversation->id);

            return $conversation->fresh(['participants.user:id,name,email,avatar_path,updated_at']);
        });
    }

    public function createTicketConversation(User $user, array $data): MessengerConversation
    {
        $ticketReference = trim((string) $data['ticket_reference']);

        $participantIds = collect($data['participant_ids'] ?? [])
            ->filter(fn ($id) => (int) $id !== (int) $user->id)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $users = User::query()->whereIn('id', $participantIds)->get()->keyBy('id');
        foreach ($participantIds as $id) {
            $target = $users->get($id);
            if (! $target || ! $target->isActive()) {
                throw ValidationException::withMessages(['participant_ids' => "User {$id} is invalid or inactive."]);
            }
        }

        return DB::transaction(function () use ($user, $data, $participantIds, $ticketReference): MessengerConversation {
            $existing = MessengerConversation::query()
                ->where('type', 'ticket')
                ->where('ticket_reference', $ticketReference)
                ->where('status', '!=', MessengerConversation::STATUS_DELETED)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $participant = $this->access->activeParticipant($user, $existing);
                if ($participant) {
                    return $existing->fresh(['participants.user:id,name,email,avatar_path,updated_at']);
                }
            }

            $conversation = MessengerConversation::create([
                'type' => 'ticket',
                'title' => $data['subject'] ?? ('Ticket '.$ticketReference),
                'ticket_reference' => $ticketReference,
                'status' => MessengerConversation::STATUS_ACTIVE,
                'owner_user_id' => $user->id,
                'version' => 1,
            ]);

            $this->createParticipant($conversation, $user->id, 'owner', $user->id);
            $this->ensureReadState($conversation->id, $user->id);
            foreach ($participantIds as $participantId) {
                $this->createParticipant($conversation, $participantId, 'member', $user->id);
                $this->ensureReadState($conversation->id, $participantId);
            }

            MessengerTicketLink::firstOrCreate(
                ['ticket_reference' => $ticketReference],
                [
                    'conversation_id' => $conversation->id,
                    'subject' => $data['subject'] ?? null,
                    'status' => 1,
                ],
            );

            $this->audit->log($user, 'messenger.conversation.ticket_created', 'success', 'conversation', $conversation->id, null, [
                'ticket_reference' => $ticketReference,
            ]);

            return $conversation->fresh(['participants.user:id,name,email,avatar_path,updated_at']);
        });
    }

    public function show(User $user, MessengerConversation $conversation): array
    {
        $participant = $this->access->assertConversationAccessible($user, $conversation);
        $conversation->load([
            'participants.user:id,name,email,user_name,avatar_path,updated_at',
            'creator:id,name,user_name',
            'groupPermissions',
            'pins' => fn ($q) => $q->whereHas('message', fn ($mq) => $mq->where('conversation_id', $conversation->id))->with([
                'message:id,conversation_id,sender_user_id,body,status,createdDateTime,edited_at,deleted_at',
                'message.sender:id,name,user_name',
            ]),
        ]);

        $readStates = MessengerReadState::query()
            ->where('conversation_id', $conversation->id)
            ->get()
            ->keyBy('app_user_id');

        $unread = (int) ($readStates->get($user->id)?->unread_count ?? 0);

        $prefs = MessengerUserPreference::query()
            ->where('app_user_id', $user->id)
            ->where('conversation_id', $conversation->id)
            ->whereIn('preference_key', ['pinned', 'wallpaper', 'bubble_color'])
            ->get()
            ->keyBy('preference_key');

        $participantBubbleColors = MessengerUserPreference::query()
            ->where('conversation_id', $conversation->id)
            ->where('preference_key', 'bubble_color')
            ->whereIn('app_user_id', $conversation->participants->where('status', MessengerParticipant::STATUS_ACTIVE)->pluck('app_user_id')->all())
            ->get()
            ->mapWithKeys(fn ($p) => [(int) $p->app_user_id => $p->value]);

        $groupWallpaper = $conversation->type === 'group'
            ? $this->preferences->groupWallpaper((int) $conversation->id)
            : null;

        $activeParticipants = $conversation->participants->where('status', MessengerParticipant::STATUS_ACTIVE);
        $presence = $this->presence->detailsFor($conversation->participants->pluck('app_user_id')->all());
        $other = $activeParticipants->firstWhere('app_user_id', '!=', $user->id);
        $title = $conversation->title;
        $avatarUser = null;
        if ($conversation->type === 'dm' && $other?->user) {
            $title = $other->user->name;
            $avatarUser = $other->user;
        } elseif ($conversation->type === 'saved') {
            $title = $title ?: 'Saved Messages';
        }

        $pinnedMessages = $conversation->pins
            ->sortByDesc('createdDateTime')
            ->values()
            ->map(fn ($pin) => [
                'id' => $pin->id,
                'message_id' => $pin->message_id,
                'pinned_by' => $pin->app_user_id,
                'message' => $pin->message ? [
                    'id' => $pin->message->id,
                    'body' => $pin->message->status === MessengerMessage::STATUS_DELETED ? null : $pin->message->body,
                    'status' => $pin->message->status,
                    'createdDateTime' => $pin->message->createdDateTime,
                    'sender' => $pin->message->sender ? [
                        'id' => $pin->message->sender->id,
                        'name' => $pin->message->sender->name,
                        'user_name' => $pin->message->sender->user_name ?? null,
                    ] : null,
                ] : null,
            ])->all();

        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'title' => $title,
            'description' => $conversation->description,
            'avatar_url' => $this->avatarUrl($conversation),
            'group_wallpaper' => $groupWallpaper,
            'status' => $conversation->status,
            'created_at' => $conversation->created_at,
            'created_by' => $conversation->createdUser,
            'created_by_user' => $conversation->creator ? [
                'id' => $conversation->creator->id,
                'name' => $conversation->creator->name,
                'user_name' => $conversation->creator->user_name,
                'avatar_url' => $conversation->creator->avatar_url,
            ] : null,
            'owner_user_id' => $conversation->owner_user_id,
            'ticket_reference' => $conversation->ticket_reference,
            'last_message_at' => $conversation->last_message_at,
            'version' => $conversation->version,
            'role' => $participant->role,
            'can_manage' => $this->access->isAdminRole($participant->role),
            'can_write' => true,
            'permissions' => $this->access->permissionsFor($user, $conversation, $participant),
            'message_retention_days' => $conversation->message_retention_days,
            'unread_count' => $unread,
            'read_receipts' => $readStates->map(static fn (MessengerReadState $state): array => [
                'user_id' => (int) $state->app_user_id,
                'last_read_message_id' => $state->last_read_message_id ? (int) $state->last_read_message_id : null,
                'last_read_at' => $state->last_read_at,
            ])->values()->all(),
            'is_pinned' => (bool) ($prefs->get('pinned')?->value ?? false),
            'wallpaper' => $prefs->get('wallpaper')?->value,
            'bubble_color' => $prefs->get('bubble_color')?->value,
            'avatar_user' => $avatarUser ? [
                'id' => $avatarUser->id,
                'name' => $avatarUser->name,
                'user_name' => $avatarUser->user_name,
                'avatar_url' => $avatarUser->avatar_url,
                ...$this->presenceFields($presence, (int) $avatarUser->id),
            ] : null,
            'participants' => $conversation->participants->map(fn (MessengerParticipant $p) => [
                'id' => $p->id,
                'user_id' => $p->app_user_id,
                'role' => $p->role,
                'status' => $p->status,
                'joined_at' => $p->joined_at,
                'left_at' => $p->left_at,
                'bubble_color' => $participantBubbleColors->get((int) $p->app_user_id),
                'user' => $p->user ? [
                    'id' => $p->user->id,
                    'name' => $p->user->name,
                    'email' => $p->user->email,
                    'user_name' => $p->user->user_name,
                    'avatar_url' => $p->user->avatar_url,
                    ...$this->presenceFields($presence, (int) $p->app_user_id),
                ] : null,
            ])->values()->all(),
            'admins' => $activeParticipants
                ->filter(static fn (MessengerParticipant $p): bool => in_array($p->role, ['owner', 'admin'], true))
                ->map(fn (MessengerParticipant $p): array => [
                    'id' => (int) $p->app_user_id,
                    'name' => $p->user?->name,
                    'user_name' => $p->user?->user_name,
                    'avatar_url' => $p->user?->avatar_url,
                    ...$this->presenceFields($presence, (int) $p->app_user_id),
                    'role' => $p->role,
                ])
                ->values()
                ->all(),
            'group_permissions' => $conversation->groupPermissions->map(fn ($permission): array => [
                'role' => $permission->role,
                'permission_key' => $permission->permission_key,
                'allowed' => (bool) $permission->allowed,
            ])->values()->all(),
            'pinned_messages' => $pinnedMessages,
            'pinned_message_id' => $pinnedMessages[0]['message_id'] ?? null,
        ];
    }

    public function update(User $user, MessengerConversation $conversation, array $data): MessengerConversation
    {
        $this->access->assertCanManageConversation($user, $conversation, 'group.rename');

        $updates = [];
        if (array_key_exists('title', $data)) {
            $updates['title'] = $data['title'];
        }
        if (array_key_exists('description', $data)) {
            $updates['description'] = $data['description'];
        }
        if (array_key_exists('message_retention_days', $data)) {
            $retentionDays = $data['message_retention_days'];
            $updates['message_retention_days'] = $retentionDays === null || $retentionDays === '' ? null : (int) $retentionDays;
        }

        if ($updates !== []) {
            $conversation->update($updates);
            $this->audit->log($user, 'messenger.conversation.updated', 'success', 'conversation', $conversation->id, null, $updates);
        }

        if (array_key_exists('group_wallpaper', $data)) {
            $this->preferences->setGroupWallpaper($user, $conversation, $data['group_wallpaper'] ?: null);
        }

        $conversation = $conversation->fresh();
        $this->broadcastUpdate($conversation);

        return $conversation;
    }

    public function uploadAvatar(User $user, MessengerConversation $conversation, UploadedFile $file): MessengerConversation
    {
        if ($conversation->type !== 'group') {
            throw ValidationException::withMessages(['avatar' => 'Only groups have a group photo.']);
        }

        $this->access->assertCanManageConversation($user, $conversation);

        $disk = (string) config('messenger.disk', 'messenger');
        $extension = strtolower((string) ($file->guessExtension() ?: 'jpg'));
        $path = 'messenger/avatars/'.$conversation->id.'/'.Str::random(40).'.'.$extension;

        Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path));

        $previousPath = $conversation->avatar_path;
        $conversation->update(['avatar_path' => $path]);

        if ($previousPath && $previousPath !== $path && Storage::disk($disk)->exists($previousPath)) {
            Storage::disk($disk)->delete($previousPath);
        }

        $this->audit->log($user, 'messenger.conversation.avatar_updated', 'success', 'conversation', $conversation->id);
        $conversation = $conversation->fresh();
        $this->broadcastUpdate($conversation);

        return $conversation;
    }

    public function avatar(User $user, MessengerConversation $conversation): StreamedResponse
    {
        $this->access->assertConversationAccessible($user, $conversation);

        if (! $conversation->avatar_path) {
            abort(404);
        }

        $disk = (string) config('messenger.disk', 'messenger');
        if (! Storage::disk($disk)->exists($conversation->avatar_path)) {
            abort(404);
        }

        $mime = Storage::disk($disk)->mimeType($conversation->avatar_path) ?: 'application/octet-stream';

        return Storage::disk($disk)->response($conversation->avatar_path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function archive(User $user, MessengerConversation $conversation): MessengerConversation
    {
        if ($conversation->type === 'group') {
            $this->access->assertCanManageConversation($user, $conversation);
        } else {
            $this->access->assertConversationAccessible($user, $conversation);
        }

        $conversation->update(['status' => MessengerConversation::STATUS_ARCHIVED]);
        $this->audit->log($user, 'messenger.conversation.archived', 'success', 'conversation', $conversation->id);

        return $conversation->fresh();
    }

    public function restore(User $user, MessengerConversation $conversation): MessengerConversation
    {
        if ($conversation->type === 'group') {
            $this->access->assertCanManageConversation($user, $conversation);
        } else {
            $this->access->assertConversationAccessible($user, $conversation);
        }

        $conversation->update(['status' => MessengerConversation::STATUS_ACTIVE]);
        $this->audit->log($user, 'messenger.conversation.restored', 'success', 'conversation', $conversation->id);

        return $conversation->fresh();
    }

    public function tombstone(User $user, MessengerConversation $conversation): void
    {
        if ($conversation->type === 'group') {
            $this->access->assertCanManageConversation($user, $conversation);
        } else {
            $this->access->assertConversationAccessible($user, $conversation);
        }

        $conversation->update(['status' => MessengerConversation::STATUS_DELETED]);
        $this->audit->log($user, 'messenger.conversation.deleted', 'success', 'conversation', $conversation->id);
    }

    private function createParticipant(MessengerConversation $conversation, int $userId, string $role, int $invitedBy): MessengerParticipant
    {
        $participant = MessengerParticipant::updateOrCreate(
            ['conversation_id' => $conversation->id, 'app_user_id' => $userId],
            [
                'role' => $role,
                'status' => MessengerParticipant::STATUS_ACTIVE,
                'joined_at' => now(),
                'left_at' => null,
                'invited_by' => $invitedBy,
            ],
        );

        return $participant;
    }

    private function ensureReadState(int $conversationId, int $userId): void
    {
        MessengerReadState::firstOrCreate(
            ['conversation_id' => $conversationId, 'app_user_id' => $userId],
            ['unread_count' => 0],
        );
    }

    private function defaultGroupTitle(User $user): string
    {
        // Resolve with a locking read so the following count sees other committed
        // creations and the per-company numbering stays unique under concurrency.
        $company = $this->resolveUserCompany($user, lock: true);

        $companyName = trim((string) ($company?->companyShortName ?? ''));
        if ($companyName === '') {
            $companyName = trim((string) config('app.name', 'Company'));
        }
        if ($companyName === '') {
            $companyName = 'Company';
        }

        if ($company === null) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
        }

        $prefix = $companyName.' - Group ';

        $titles = MessengerConversation::query()
            ->where('type', 'group')
            ->when($company, fn ($query) => $query->whereIn('owner_user_id', function ($sub) use ($company): void {
                $sub->select('users.id')
                    ->from('users')
                    ->join('center_master', 'center_master.centerID', '=', 'users.main_center_id')
                    ->where('center_master.companyMasterID', $company->companyID);
            }))
            ->pluck('title');

        $highestNumber = 0;
        foreach ($titles as $title) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', (string) $title, $matches) === 1) {
                $highestNumber = max($highestNumber, (int) $matches[1]);
            }
        }

        // Base the next number on the number of existing company groups, while
        // never reusing a number that is still present after a deletion.
        $nextNumber = max($titles->count(), $highestNumber) + 1;

        return $prefix.$nextNumber;
    }

    private function resolveUserCompany(User $user, bool $lock = false): ?CompanyMaster
    {
        if (! $user->main_center_id) {
            return null;
        }

        $query = CompanyMaster::query()
            ->join('center_master', 'center_master.companyMasterID', '=', 'company_master.companyID')
            ->where('center_master.centerID', $user->main_center_id)
            ->select('company_master.*');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function avatarUrl(MessengerConversation $conversation): ?string
    {
        if (! $conversation->avatar_path) {
            return null;
        }

        $version = $conversation->modifiedDateTime?->getTimestamp() ?? $conversation->updated_at?->getTimestamp();

        return route('messenger.conversations.avatar', [
            'conversation' => $conversation->id,
            'v' => $version,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $presence
     * @return array<string, mixed>
     */
    private function presenceFields(array $presence, int $userId): array
    {
        return $presence[$userId] ?? [
            'status' => 'offline',
            'presence_last_activity_at' => null,
            'presence_selected_status' => null,
        ];
    }

    /**
     * Broadcast a lightweight conversation payload to the conversation channel
     * and every active member's personal channel. Personal channels are what
     * keep the sidebar list current when the user is viewing another chat.
     */
    public function broadcastUpdate(MessengerConversation $conversation, string $reason = 'updated'): void
    {
        $conversation->loadMissing('participants');

        $activeParticipants = $conversation->participants
            ->where('status', MessengerParticipant::STATUS_ACTIVE);
        $presence = $this->presence->detailsFor($activeParticipants->pluck('app_user_id')->all());

        $payload = [
            'conversation' => [
                'id' => $conversation->id,
                'type' => $conversation->type,
                'title' => $conversation->type === 'group' ? $conversation->title : null,
                'description' => $conversation->description,
                'avatar_url' => $this->avatarUrl($conversation),
                'group_wallpaper' => $conversation->type === 'group'
                    ? $this->preferences->groupWallpaper((int) $conversation->id)
                    : null,
                'status' => $conversation->status,
                'owner_user_id' => $conversation->owner_user_id,
                'last_message_at' => $conversation->last_message_at,
                'participant_count' => $activeParticipants->count(),
                'message_retention_days' => $conversation->message_retention_days,
                'participants' => $activeParticipants->map(fn (MessengerParticipant $participant): array => [
                    'id' => $participant->id,
                    'user_id' => $participant->app_user_id,
                    'role' => $participant->role,
                    'status' => $participant->status,
                    'user' => $participant->user ? [
                        'id' => $participant->user->id,
                        'name' => $participant->user->name,
                        'user_name' => $participant->user->user_name,
                        'avatar_url' => $participant->user->avatar_url,
                        ...$this->presenceFields($presence, (int) $participant->app_user_id),
                    ] : null,
                ])->values()->all(),
            ],
            'reason' => $reason,
        ];

        try {
            event(new ConversationUpdated(
                (int) $conversation->id,
                $payload,
                $activeParticipants->pluck('app_user_id')->map(static fn ($id): int => (int) $id)->all(),
            ));
        } catch (Throwable $exception) {
            // The conversation change is already committed. A broadcasting
            // outage must not make the admin action appear to have failed.
            report($exception);
        }
    }

    private function seedDefaultGroupPermissions(MessengerConversation $conversation, User $user): void
    {
        $defaults = [
            'owner' => ['group.invite' => true, 'group.remove' => true, 'group.rename' => true, 'message.delete_others' => true],
            'admin' => ['group.invite' => true, 'group.remove' => true, 'group.rename' => true, 'message.delete_others' => true],
            'moderator' => ['group.invite' => true, 'group.remove' => true, 'group.rename' => false, 'message.delete_others' => true],
            'member' => ['group.invite' => false, 'group.remove' => false, 'group.rename' => false, 'message.delete_others' => false],
        ];

        foreach ($defaults as $role => $permissions) {
            foreach ($permissions as $key => $allowed) {
                MessengerGroupPermission::updateOrCreate(
                    [
                        'conversation_id' => $conversation->id,
                        'role' => $role,
                        'permission_key' => $key,
                    ],
                    [
                        'allowed' => $allowed,
                        'createdUser' => $user->id,
                        'createdDateTime' => now(),
                        'modifiedUser' => $user->id,
                        'modifiedDateTime' => now(),
                    ],
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $prefs
     * @return array<string, mixed>
     */
    private function serializeConversationListItem(MessengerConversation $conversation, User $user, ?MessengerReadState $readState, $lastMessage, array $prefs = [], ?string $groupWallpaper = null, array $presence = []): array
    {
        $activeParticipants = $conversation->participants->where('status', MessengerParticipant::STATUS_ACTIVE);
        $other = $activeParticipants->firstWhere('app_user_id', '!=', $user->id);
        $title = $conversation->title;
        $avatarUser = null;

        if ($conversation->type === 'dm' && $other?->user) {
            $title = $other->user->name;
            $avatarUser = $other->user;
        }

        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'title' => $title,
            'description' => $conversation->description,
            'avatar_url' => $this->avatarUrl($conversation),
            'group_wallpaper' => $conversation->type === 'group' ? $groupWallpaper : null,
            'status' => $conversation->status,
            'role' => $conversation->participant_role ?? null,
            'can_manage' => $this->access->isAdminRole((string) ($conversation->participant_role ?? '')),
            'can_write' => true,
            'created_at' => $conversation->created_at,
            'ticket_reference' => $conversation->ticket_reference,
            'last_message_at' => $conversation->last_message_at,
            'participant_count' => (int) ($conversation->participant_count ?? $activeParticipants->count()),
            'unread_count' => (int) ($readState?->unread_count ?? 0),
            'is_pinned' => (bool) ($prefs['pinned'] ?? false),
            'wallpaper' => $prefs['wallpaper'] ?? null,
            'message_retention_days' => $conversation->message_retention_days,
            'avatar_user' => $avatarUser ? [
                'id' => $avatarUser->id,
                'name' => $avatarUser->name,
                'user_name' => $avatarUser->user_name,
                'avatar_url' => $avatarUser->avatar_url,
                ...$this->presenceFields($presence, (int) $avatarUser->id),
            ] : null,
            'last_message' => $lastMessage ? [
                'id' => $lastMessage->id,
                'body' => $lastMessage->status === MessengerMessage::STATUS_DELETED ? null : $lastMessage->body,
                'status' => $lastMessage->status,
                'sender_user_id' => $lastMessage->sender_user_id,
                'sender_name' => $lastMessage->sender?->name,
                'sender_user_name' => $lastMessage->sender?->user_name,
                'createdDateTime' => $lastMessage->createdDateTime,
            ] : null,
        ];
    }
}

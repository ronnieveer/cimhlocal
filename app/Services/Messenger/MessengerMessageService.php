<?php

namespace App\Services\Messenger;

use App\Events\Messenger\MessageCreated;
use App\Events\Messenger\MessageDeleted;
use App\Events\Messenger\MessageUpdated;
use App\Events\Messenger\ReactionUpdated;
use App\Jobs\Messenger\NotifyMessageRecipients;
use App\Models\MessengerAttachment;
use App\Models\MessengerConversation;
use App\Models\MessengerMessage;
use App\Models\MessengerMessageReaction;
use App\Models\MessengerMessageRevision;
use App\Models\MessengerParticipant;
use App\Models\MessengerReadState;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessengerMessageService
{
    public function __construct(
        private readonly MessengerAccessService $access,
        private readonly MessengerAuditService $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function list(User $user, MessengerConversation $conversation, array $filters): array
    {
        $this->access->assertConversationAccessible($user, $conversation);

        $limit = min(max((int) ($filters['limit'] ?? 30), 1), 100);
        $before = isset($filters['before']) ? (int) $filters['before'] : null;
        $after = isset($filters['after']) ? (int) $filters['after'] : null;

        $query = MessengerMessage::query()
            ->where('conversation_id', $conversation->id)
            ->with([
                'sender:id,name,email,user_name,avatar_path,updated_at',
                'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED),
                'reactions.user:id,name',
                'replyParent:id,conversation_id,sender_user_id,body,status,createdDateTime',
                'replyParent.sender:id,name,user_name,avatar_path,updated_at',
                'forwardedParent:id,conversation_id,sender_user_id,body,status,createdDateTime',
                'forwardedParent.sender:id,name,user_name,avatar_path,updated_at',
            ]);

        if ($before) {
            $query->where('id', '<', $before);
        }
        if ($after) {
            $query->where('id', '>', $after);
        }

        $messages = $query->orderByDesc('id')->limit($limit + 1)->get();
        $hasMore = $messages->count() > $limit;
        if ($hasMore) {
            $messages = $messages->take($limit);
        }

        $messages = $messages->sortBy('id')->values();

        return [
            'data' => $messages->map(fn (MessengerMessage $message) => $this->serializeMessage($message))->all(),
            'meta' => [
                'has_more' => $hasMore,
                'limit' => $limit,
                'before' => $before,
                'after' => $after,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function send(User $user, MessengerConversation $conversation, array $data): array
    {
        $participant = $this->access->assertConversationAccessible($user, $conversation);

        $body = isset($data['body']) ? trim((string) $data['body']) : null;
        $body = $body === '' ? null : $body;
        $attachmentIds = collect($data['attachment_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all();
        $clientRequestId = $data['client_request_id'] ?? null;

        if ($body === null && $attachmentIds === []) {
            throw ValidationException::withMessages(['body' => 'Message body or attachments are required.']);
        }

        $replyTo = $this->resolveRelatedMessage($user, $data['reply_to_message_id'] ?? null);
        $forwardedFrom = $this->resolveRelatedMessage($user, $data['forwarded_from_message_id'] ?? null);
        $mentions = $this->resolveMentions($conversation, $body, $participant, $data['mentions'] ?? []);

        if ($clientRequestId) {
            $existing = MessengerMessage::query()
                ->where('conversation_id', $conversation->id)
                ->where('client_request_id', $clientRequestId)
                ->first();
            if ($existing) {
                $existing->load(['sender:id,name,email,user_name,avatar_path,updated_at', 'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED), 'reactions.user:id,name', 'replyParent.sender:id,name,user_name,avatar_path,updated_at', 'forwardedParent.sender:id,name,user_name,avatar_path,updated_at']);

                return $this->serializeMessage($existing);
            }
        }

        $message = DB::transaction(function () use ($user, $conversation, $body, $attachmentIds, $clientRequestId, $replyTo, $forwardedFrom, $mentions): MessengerMessage {
            $message = MessengerMessage::create([
                'conversation_id' => $conversation->id,
                'sender_user_id' => $user->id,
                'type' => MessengerMessage::TYPE_USER,
                'body' => $body,
                'reply_to_message_id' => $replyTo?->id,
                'forwarded_from_message_id' => $forwardedFrom?->id,
                'visibility' => 'public',
                'status' => MessengerMessage::STATUS_SENT,
                'version' => 1,
                'client_request_id' => $clientRequestId,
                'search_vector' => $body,
                'mentions' => $mentions !== [] ? $mentions : null,
            ]);

            if ($attachmentIds !== []) {
                $attachments = MessengerAttachment::query()
                    ->whereIn('id', $attachmentIds)
                    ->where('conversation_id', $conversation->id)
                    ->where('uploader_user_id', $user->id)
                    ->whereIn('status', [MessengerAttachment::STATUS_PENDING, MessengerAttachment::STATUS_ATTACHED])
                    ->lockForUpdate()
                    ->get();

                if ($attachments->count() !== count($attachmentIds)) {
                    throw ValidationException::withMessages(['attachment_ids' => 'One or more attachments are invalid.']);
                }

                MessengerAttachment::query()
                    ->whereIn('id', $attachments->pluck('id')->all())
                    ->update([
                        'message_id' => $message->id,
                        'status' => MessengerAttachment::STATUS_ATTACHED,
                        'modifiedUser' => $user->id,
                        'modifiedDateTime' => now(),
                    ]);
            }

            $conversation->update(['last_message_at' => now()]);

            MessengerReadState::query()
                ->where('conversation_id', $conversation->id)
                ->where('app_user_id', '!=', $user->id)
                ->update([
                    'unread_count' => DB::raw('unread_count + 1'),
                    'modifiedUser' => $user->id,
                    'modifiedDateTime' => now(),
                ]);

            MessengerReadState::updateOrCreate(
                ['conversation_id' => $conversation->id, 'app_user_id' => $user->id],
                ['unread_count' => 0, 'last_read_message_id' => $message->id, 'last_read_at' => now()],
            );

            $this->audit->log($user, 'messenger.message.sent', 'success', 'message', $message->id, null, [
                'conversation_id' => $conversation->id,
            ]);

            return $message;
        });

        $message->load(['sender:id,name,email,user_name,avatar_path,updated_at', 'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED), 'reactions.user:id,name', 'replyParent.sender:id,name,user_name,avatar_path,updated_at', 'forwardedParent.sender:id,name,user_name,avatar_path,updated_at']);

        $this->dispatchIfClassExists(MessageCreated::class, $message);
        $this->dispatchJobIfClassExists(NotifyMessageRecipients::class, $message->id, (int) $user->id);

        return $this->serializeMessage($message);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    public function createSystemMessage(MessengerConversation $conversation, ?User $actor, string $eventType, string $body, array $metadata = []): array
    {
        $message = DB::transaction(function () use ($conversation, $actor, $eventType, $body, $metadata): MessengerMessage {
            $message = MessengerMessage::create([
                'conversation_id' => $conversation->id,
                'sender_user_id' => $actor?->id,
                'type' => MessengerMessage::TYPE_SYSTEM,
                'body' => $body,
                'visibility' => 'public',
                'status' => MessengerMessage::STATUS_SENT,
                'version' => 1,
                'search_vector' => $body,
                'metadata' => array_merge(['event_type' => $eventType], $metadata),
            ]);

            $conversation->update(['last_message_at' => now()]);

            MessengerReadState::query()
                ->where('conversation_id', $conversation->id)
                ->when($actor?->id, fn ($query, $actorId) => $query->where('app_user_id', '!=', $actorId))
                ->update([
                    'unread_count' => DB::raw('unread_count + 1'),
                    'modifiedUser' => $actor?->id,
                    'modifiedDateTime' => now(),
                ]);

            if ($actor?->id) {
                MessengerReadState::updateOrCreate(
                    ['conversation_id' => $conversation->id, 'app_user_id' => $actor->id],
                    ['unread_count' => 0, 'last_read_message_id' => $message->id, 'last_read_at' => now()],
                );
            }

            $this->audit->log($actor, 'messenger.system_message.created', 'success', 'message', $message->id, null, [
                'conversation_id' => $conversation->id,
                'event_type' => $eventType,
            ]);

            return $message;
        });

        $message->load([
            'sender:id,name,email,user_name,avatar_path,updated_at',
            'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED),
            'reactions.user:id,name',
            'replyParent.sender:id,name,user_name,avatar_path,updated_at',
            'forwardedParent.sender:id,name,user_name,avatar_path,updated_at',
        ]);

        $this->dispatchIfClassExists(MessageCreated::class, $message);

        return $this->serializeMessage($message);
    }

    /**
     * @return array<string, mixed>
     */
    public function edit(User $user, MessengerMessage $message, array $data): array
    {
        if (($message->type ?? MessengerMessage::TYPE_USER) === MessengerMessage::TYPE_SYSTEM) {
            throw ValidationException::withMessages(['message' => 'System events cannot be edited.']);
        }

        $conversation = MessengerConversation::query()->findOrFail($message->conversation_id);
        $participant = $this->access->assertConversationAccessible($user, $conversation);
        $this->access->assertCanEditMessage($user, $conversation, $participant, (int) $message->sender_user_id);

        $version = (int) ($data['version'] ?? 0);
        $body = trim((string) $data['body']);
        $mentions = $this->resolveMentions($conversation, $body, $participant, $data['mentions'] ?? []);

        $updated = DB::transaction(function () use ($user, $conversation, $message, $version, $body, $mentions): array {
            $fresh = MessengerMessage::query()->whereKey($message->id)->lockForUpdate()->firstOrFail();

            if ((int) $fresh->version !== $version) {
                $fresh->load(['sender:id,name,email,user_name,avatar_path,updated_at', 'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED), 'reactions.user:id,name', 'replyParent.sender:id,name,user_name,avatar_path,updated_at', 'forwardedParent.sender:id,name,user_name,avatar_path,updated_at']);
                throw ValidationException::withMessages([
                    'version' => 'Message was updated by another action. Refresh and retry.',
                    'current' => $this->serializeMessage($fresh),
                ])->status(409);
            }

            $revisionDays = $this->revisionRetentionDays($conversation);
            if ($revisionDays > 0) {
                MessengerMessageRevision::create([
                    'message_id' => $fresh->id,
                    'body' => $fresh->body,
                    'version' => $fresh->version,
                    'edited_by' => $user->id,
                ]);
            }

            $fresh->update([
                'body' => $body,
                'status' => MessengerMessage::STATUS_EDITED,
                'version' => $fresh->version + 1,
                'edited_at' => now(),
                'search_vector' => $body,
                'mentions' => $mentions !== [] ? $mentions : null,
            ]);

            $this->audit->log($user, 'messenger.message.edited', 'success', 'message', $fresh->id, null, [
                'conversation_id' => $conversation->id,
            ]);

            $fresh->load(['sender:id,name,email,user_name,avatar_path,updated_at', 'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED), 'reactions.user:id,name', 'replyParent.sender:id,name,user_name,avatar_path,updated_at', 'forwardedParent.sender:id,name,user_name,avatar_path,updated_at']);

            return [
                'message' => $this->serializeMessage($fresh),
                'broadcast' => $fresh,
            ];
        });

        $this->dispatchIfClassExists(MessageUpdated::class, $updated['broadcast']);
        $this->dispatchJobIfClassExists(NotifyMessageRecipients::class, (int) $message->id, (int) $user->id);

        return $updated['message'];
    }

    public function delete(User $user, MessengerMessage $message): array
    {
        $conversation = MessengerConversation::query()->findOrFail($message->conversation_id);
        $participant = $this->access->assertConversationAccessible($user, $conversation);
        $this->access->assertCanDeleteMessage($user, $conversation, $participant, (int) $message->sender_user_id);

        if (($message->type ?? MessengerMessage::TYPE_USER) === MessengerMessage::TYPE_SYSTEM) {
            throw ValidationException::withMessages(['message' => 'System events cannot be deleted.']);
        }

        $message->update([
            'status' => MessengerMessage::STATUS_DELETED,
            'deleted_at' => now(),
            'body' => null,
            'search_vector' => null,
            'mentions' => null,
            'metadata' => null,
        ]);

        $this->audit->log($user, 'messenger.message.deleted', 'success', 'message', $message->id, null, [
            'conversation_id' => $conversation->id,
        ]);

        $message->load(['sender:id,name,email,user_name,avatar_path,updated_at', 'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED), 'reactions.user:id,name', 'replyParent.sender:id,name,user_name,avatar_path,updated_at', 'forwardedParent.sender:id,name,user_name,avatar_path,updated_at']);
        $this->dispatchIfClassExists(MessageDeleted::class, $message);

        return $this->serializeMessage($message);
    }

    /**
     * @param  array<int, int>  $conversationIds
     * @return array<int, array<string, mixed>>
     */
    public function forward(User $user, MessengerMessage $message, array $conversationIds): array
    {
        $sourceConversation = MessengerConversation::query()->findOrFail($message->conversation_id);
        $this->access->assertConversationAccessible($user, $sourceConversation);

        $ids = collect($conversationIds)->map(fn ($id) => (int) $id)->unique()->values();
        $results = [];

        foreach ($ids as $conversationId) {
            $targetConversation = MessengerConversation::query()->findOrFail($conversationId);
            $this->access->assertConversationAccessible($user, $targetConversation);

            $results[] = $this->send($user, $targetConversation, [
                'body' => $message->status === MessengerMessage::STATUS_DELETED ? null : $message->body,
                'forwarded_from_message_id' => $message->id,
                'attachment_ids' => [],
            ]);
        }

        return $results;
    }

    /**
     * @return array<string, mixed>
     */
    public function toggleReaction(User $user, MessengerMessage $message, string $emoji): array
    {
        $conversation = MessengerConversation::query()->findOrFail($message->conversation_id);
        $this->access->assertConversationAccessible($user, $conversation);

        $existing = MessengerMessageReaction::query()
            ->where('message_id', $message->id)
            ->where('app_user_id', $user->id)
            ->where('emoji', $emoji)
            ->first();

        if ($existing) {
            $existing->delete();
            $action = 'removed';
        } else {
            MessengerMessageReaction::create([
                'message_id' => $message->id,
                'app_user_id' => $user->id,
                'emoji' => $emoji,
            ]);
            $action = 'added';
        }

        $this->audit->log($user, 'messenger.reaction.'.$action, 'success', 'message', $message->id, null, [
            'conversation_id' => $conversation->id,
            'emoji' => $emoji,
        ]);

        $message->load('reactions.user:id,name');
        $this->dispatchIfClassExists(ReactionUpdated::class, $message);

        return [
            'message_id' => $message->id,
            'reactions' => $message->reactions->map(fn (MessengerMessageReaction $r) => [
                'id' => $r->id,
                'emoji' => $r->emoji,
                'user' => $r->user ? ['id' => $r->user->id, 'name' => $r->user->name] : null,
            ])->values()->all(),
        ];
    }

    private function resolveRelatedMessage(User $user, mixed $messageId): ?MessengerMessage
    {
        if (! $messageId) {
            return null;
        }

        $message = MessengerMessage::query()->find((int) $messageId);
        if (! $message) {
            throw ValidationException::withMessages(['message' => 'Related message not found.']);
        }

        $conversation = MessengerConversation::query()->findOrFail($message->conversation_id);
        $this->access->assertConversationAccessible($user, $conversation);

        return $message;
    }

    private function revisionRetentionDays(MessengerConversation $conversation): int
    {
        $policy = $conversation->retentionPolicy;
        if ($policy) {
            return max((int) $policy->revision_retention_days, 0);
        }

        return 365;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeMessage(MessengerMessage $message): array
    {
        $deleted = (int) $message->status === MessengerMessage::STATUS_DELETED;
        $system = ($message->type ?? MessengerMessage::TYPE_USER) === MessengerMessage::TYPE_SYSTEM;

        $editedAt = $message->edited_at;
        $isEdited = ! $deleted && ! $system && $editedAt !== null;

        return [
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'sender_user_id' => $message->sender_user_id,
            'type' => $message->type ?? MessengerMessage::TYPE_USER,
            'is_system' => $system,
            'sender' => $message->sender ? [
                'id' => $message->sender->id,
                'name' => $message->sender->name,
                'user_name' => $message->sender->user_name ?? null,
                'avatar_url' => $message->sender->avatar_url ?? null,
            ] : null,
            'body' => $deleted ? null : $message->body,
            'status' => $message->status,
            'version' => $message->version,
            'reply_to_message_id' => $message->reply_to_message_id,
            'forwarded_from_message_id' => $message->forwarded_from_message_id,
            'reply_to' => $message->relationLoaded('replyParent') && $message->replyParent ? [
                'id' => $message->replyParent->id,
                'sender_user_id' => $message->replyParent->sender_user_id,
                'sender_name' => $message->replyParent->sender?->name,
                'body' => $message->replyParent->status === MessengerMessage::STATUS_DELETED ? null : mb_substr((string) $message->replyParent->body, 0, 140),
            ] : null,
            'forwarded_from' => $message->relationLoaded('forwardedParent') && $message->forwardedParent ? [
                'id' => $message->forwardedParent->id,
                'conversation_id' => $message->forwardedParent->conversation_id,
                'sender_user_id' => $message->forwardedParent->sender_user_id,
                'sender_name' => $message->forwardedParent->sender?->name,
            ] : null,
            'attachments' => $message->relationLoaded('attachments') ? $message->attachments->map(fn (MessengerAttachment $a) => [
                'id' => $a->id,
                'original_filename' => $a->original_filename,
                'mime_type' => $a->mime_type,
                'extension' => $a->extension,
                'size_bytes' => $a->size_bytes,
                'kind' => $a->kind,
                'status' => $a->status,
                'download_url' => '/api/messenger/attachments/'.$a->id.'/download',
            ])->values()->all() : [],
            'reactions' => $message->relationLoaded('reactions') ? $message->reactions->map(fn (MessengerMessageReaction $r) => [
                'id' => $r->id,
                'emoji' => $r->emoji,
                'user_id' => $r->app_user_id,
                'user_name' => $r->user?->name,
            ])->values()->all() : [],
            'createdDateTime' => $message->createdDateTime,
            'edited_at' => $editedAt,
            'is_edited' => $isEdited,
            'deleted_at' => $message->deleted_at,
            'mentions' => $deleted ? [] : ($message->mentions ?? []),
            'mentions_all' => ! $deleted && collect($message->mentions ?? [])->contains(
                static fn ($mention): bool => is_array($mention) && ! empty($mention['all']),
            ),
            'metadata' => $message->metadata ?? [],
        ];
    }

    /**
     * Resolve mentions against the current active membership of a group.
     * Structured mentions from the composer are validated here; the server
     * never trusts client-provided ids without checking membership and that
     * the corresponding @token is still present in the message body.
     *
     * @param  array<int, array<string, mixed>>  $structured
     * @return array<int, array<string, mixed>>
     */
    private function resolveMentions(MessengerConversation $conversation, ?string $body, MessengerParticipant $author, array $structured = []): array
    {
        if ($conversation->type !== 'group' || $body === null || trim($body) === '') {
            return [];
        }

        $participants = MessengerParticipant::query()
            ->with('user:id,name,user_name')
            ->where('conversation_id', $conversation->id)
            ->where('status', MessengerParticipant::STATUS_ACTIVE)
            ->get()
            ->keyBy(static fn (MessengerParticipant $participant): int => (int) $participant->app_user_id);

        $isAdmin = $this->access->isAdminRole($author->role);
        $structured = collect($structured)->filter(static fn ($mention): bool => is_array($mention))->values();
        $wantsAll = $structured->contains(static fn (array $mention): bool => ! empty($mention['all']))
            || preg_match('/(?:^|\s)@all\b/iu', $body) === 1;

        if ($wantsAll && ! $isAdmin) {
            throw ValidationException::withMessages(['mentions' => 'Only group admins can mention everyone.']);
        }

        $mentions = [];

        if ($wantsAll) {
            $mentions[] = [
                'user_id' => 0,
                'name' => 'all',
                'user_name' => 'all',
                'all' => true,
            ];
        }

        $structuredIds = $structured
            ->pluck('user_id')
            ->filter(static fn ($id): bool => $id !== null && $id !== '')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($structuredIds->isNotEmpty()) {
            foreach ($structuredIds as $userId) {
                if (! $participants->has($userId)) {
                    throw ValidationException::withMessages(['mentions' => 'Mentioned users must be active group members.']);
                }

                $participant = $participants->get($userId);
                $user = $participant?->user;
                if (! $user) {
                    continue;
                }

                if (! $this->bodyMentionsUser($body, (string) $user->name, (string) ($user->user_name ?? ''))) {
                    continue;
                }

                $mentions[] = [
                    'user_id' => (int) $user->id,
                    'name' => $user->name,
                    'user_name' => $user->user_name,
                ];
            }

            return $this->uniqueMentions($mentions);
        }

        foreach ($participants as $participant) {
            $user = $participant->user;
            if (! $user) {
                continue;
            }

            if (! $this->bodyMentionsUser($body, (string) $user->name, (string) ($user->user_name ?? ''))) {
                continue;
            }

            $mentions[] = [
                'user_id' => (int) $user->id,
                'name' => $user->name,
                'user_name' => $user->user_name,
            ];
        }

        return $this->uniqueMentions($mentions);
    }

    private function bodyMentionsUser(string $body, string $name, string $userName): bool
    {
        foreach (array_filter([$name, $userName]) as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate === '') {
                continue;
            }

            $pattern = '/(?:^|\s)@'.preg_quote($candidate, '/').'(?=\s|[.,!?]|$)/iu';
            if (preg_match($pattern, $body) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $mentions
     * @return array<int, array<string, mixed>>
     */
    private function uniqueMentions(array $mentions): array
    {
        $seen = [];

        return array_values(array_filter($mentions, static function (array $mention) use (&$seen): bool {
            $key = ! empty($mention['all']) ? 'all' : 'user:'.(int) ($mention['user_id'] ?? 0);
            if (isset($seen[$key])) {
                return false;
            }

            $seen[$key] = true;

            return true;
        }));
    }

    private function dispatchIfClassExists(string $class, object $payload): void
    {
        if (! class_exists($class)) {
            return;
        }

        if ($payload instanceof MessengerMessage) {
            $payload->loadMissing(['sender:id,name,email,user_name,avatar_path,updated_at', 'attachments' => fn ($q) => $q->where('status', MessengerAttachment::STATUS_ATTACHED), 'reactions.user:id,name']);
            $eventPayload = $this->serializeMessage($payload);

            $participantIds = MessengerParticipant::query()
                ->where('conversation_id', (int) $payload->conversation_id)
                ->where('status', MessengerParticipant::STATUS_ACTIVE)
                ->pluck('app_user_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            event(new $class((int) $payload->conversation_id, $eventPayload, $participantIds));

            return;
        }

        if (method_exists($class, 'dispatch')) {
            $class::dispatch($payload);
        }
    }

    private function dispatchJobIfClassExists(string $class, mixed ...$args): void
    {
        if (class_exists($class)) {
            dispatch(new $class(...$args));
        }
    }
}

<?php

namespace App\Services\Messenger;

use App\Models\MessengerConversation;
use App\Models\MessengerParticipant;
use App\Models\MessengerReadState;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MessengerParticipantService
{
    public function __construct(
        private readonly MessengerAccessService $access,
        private readonly MessengerAuditService $audit,
        private readonly MessengerConversationService $conversations,
        private readonly MessengerMessageService $messages,
    ) {}

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array<string, mixed>>
     */
    public function addParticipants(User $user, MessengerConversation $conversation, array $userIds, string $role = 'member'): array
    {
        if ($conversation->type !== 'group') {
            throw ValidationException::withMessages(['conversation' => 'Participants can only be added to groups.']);
        }

        $actor = $this->access->assertCanManageConversation($user, $conversation, 'group.invite');

        if (! in_array($role, ['admin', 'moderator', 'member'], true)) {
            throw ValidationException::withMessages(['role' => 'Invalid role.']);
        }

        // Group invite permission alone must not let a member mint new admins.
        if ($role !== 'member' && ! in_array($actor->role, ['owner', 'admin'], true)) {
            throw new AuthorizationException('Only owners/admins can add admins or moderators.');
        }

        $ids = collect($userIds)->map(fn ($id) => (int) $id)->unique()->values();
        $users = User::query()->whereIn('id', $ids)->get()->keyBy('id');
        foreach ($ids as $id) {
            $target = $users->get($id);
            if (! $target || ! $target->isActive()) {
                throw ValidationException::withMessages(['user_ids' => "User {$id} is invalid or inactive."]);
            }
        }

        $addedIds = collect();

        $result = DB::transaction(function () use ($user, $conversation, $ids, $role, &$addedIds): array {
            $result = [];
            foreach ($ids as $id) {
                $participant = MessengerParticipant::query()->firstOrNew([
                    'conversation_id' => $conversation->id,
                    'app_user_id' => $id,
                ]);

                $wasActive = $participant->exists && (int) $participant->status === MessengerParticipant::STATUS_ACTIVE;
                $participant->fill([
                    'role' => $wasActive ? $participant->role : $role,
                    'status' => MessengerParticipant::STATUS_ACTIVE,
                    'joined_at' => $participant->joined_at ?? now(),
                    'left_at' => null,
                    'invited_by' => $user->id,
                ]);
                $participant->save();

                MessengerReadState::firstOrCreate(
                    ['conversation_id' => $conversation->id, 'app_user_id' => $id],
                    ['unread_count' => 0],
                );

                if (! $wasActive) {
                    $addedIds->push((int) $id);
                }

                $this->audit->log($user, 'messenger.participant.added', 'success', 'participant', $participant->id, null, [
                    'conversation_id' => $conversation->id,
                    'user_id' => $id,
                    'role' => $participant->role,
                ]);

                $result[] = [
                    'id' => $participant->id,
                    'user_id' => $participant->app_user_id,
                    'role' => $participant->role,
                    'status' => $participant->status,
                ];
            }

            return $result;
        });

        $conversation = $conversation->fresh(['participants.user:id,name,user_name,avatar_path,updated_at']);

        if ($addedIds->isNotEmpty()) {
            $names = $users->only($addedIds->all())->pluck('name')->filter()->implode(', ');

            // The system event moves the group to the top of the list and
            // raises an unread badge for everyone, so added members notice the
            // group without waiting for someone to post a message.
            $this->messages->createSystemMessage(
                $conversation,
                $user,
                'members_added',
                sprintf('%s added %s to the group.', $user->name, $names),
                ['user_ids' => $addedIds->all()],
            );
        }

        $this->conversations->broadcastUpdate($conversation, 'participants');

        return $result;
    }

    public function updateParticipant(User $user, MessengerConversation $conversation, MessengerParticipant $participant, array $data): MessengerParticipant
    {
        $this->access->assertCanManageConversation($user, $conversation);
        $actor = $this->access->activeParticipant($user, $conversation);
        if (! $actor || ! in_array($actor->role, ['owner', 'admin'], true)) {
            throw new AuthorizationException('Only owners/admins can update participants.');
        }

        if ((int) $participant->conversation_id !== (int) $conversation->id) {
            throw (new ModelNotFoundException)->setModel(MessengerParticipant::class, [$participant->id]);
        }

        if ($participant->role === 'owner' && $actor->role !== 'owner') {
            throw new AuthorizationException('Only the group owner can change the owner role.');
        }

        $updates = [];

        if (array_key_exists('role', $data) && $data['role'] !== null) {
            $role = $data['role'];
            if (! in_array($role, ['admin', 'moderator', 'member', 'owner'], true)) {
                throw ValidationException::withMessages(['role' => 'Invalid role.']);
            }
            if ($role !== 'owner' && $participant->role === 'owner') {
                $this->access->assertNotLastOwner($conversation, (int) $participant->app_user_id);
            }
            if ($role === 'owner' && $actor->role !== 'owner') {
                throw new AuthorizationException('Only owners can assign owner role.');
            }
            $updates['role'] = $role;
        }

        if (array_key_exists('status', $data) && $data['status'] !== null) {
            $status = (int) $data['status'];
            if (! in_array($status, [MessengerParticipant::STATUS_ACTIVE, MessengerParticipant::STATUS_REMOVED, MessengerParticipant::STATUS_LEFT, MessengerParticipant::STATUS_INVITED], true)) {
                throw ValidationException::withMessages(['status' => 'Invalid status.']);
            }
            if ($status !== MessengerParticipant::STATUS_ACTIVE && $participant->role === 'owner') {
                $this->access->assertNotLastOwner($conversation, (int) $participant->app_user_id);
            }
            $updates['status'] = $status;
            $updates['left_at'] = $status === MessengerParticipant::STATUS_ACTIVE ? null : now();
        }

        if ($updates !== []) {
            $beforeRole = $participant->getOriginal('role');
            $participant->update($updates);
            $this->syncOwner($conversation);
            $this->audit->log($user, 'messenger.participant.updated', 'success', 'participant', $participant->id, null, $updates + [
                'conversation_id' => $conversation->id,
            ]);

            $freshConversation = $conversation->fresh(['participants.user:id,name,user_name,avatar_path,updated_at']);
            $freshParticipant = $participant->fresh(['user:id,name,user_name,avatar_path,updated_at']);

            if (array_key_exists('role', $updates) && $updates['role'] !== $beforeRole) {
                $this->messages->createSystemMessage(
                    $freshConversation,
                    $user,
                    'role_changed',
                    sprintf('%s changed %s\'s access to %s.', $user->name, $freshParticipant?->user?->name ?? 'a member', $this->roleLabel((string) $updates['role'])),
                    [
                        'actor_user_id' => $user->id,
                        'actor_name' => $user->name,
                        'target_user_id' => $freshParticipant?->app_user_id,
                        'target_name' => $freshParticipant?->user?->name,
                        'old_role' => $beforeRole,
                        'new_role' => $updates['role'],
                    ],
                );
            }

            $this->conversations->broadcastUpdate($freshConversation, 'participants');
        }

        return $participant->fresh(['user:id,name,user_name,avatar_path,updated_at']);
    }

    public function removeParticipant(User $user, MessengerConversation $conversation, MessengerParticipant $participant): void
    {
        $this->access->assertCanManageConversation($user, $conversation, 'group.remove');
        $actor = $this->access->activeParticipant($user, $conversation);
        $canRemove = $actor && in_array($actor->role, ['owner', 'admin'], true);
        $hasPermission = $actor && $this->access->hasGroupPermission($conversation, $actor->role, 'group.remove');
        if (! $canRemove && ! $hasPermission) {
            throw new AuthorizationException('You do not have permission to remove participants.');
        }

        if ((int) $participant->conversation_id !== (int) $conversation->id) {
            throw (new ModelNotFoundException)->setModel(MessengerParticipant::class, [$participant->id]);
        }

        if ($participant->role === 'owner') {
            if (! $actor || $actor->role !== 'owner') {
                throw new AuthorizationException('Only the group owner can remove the owner.');
            }
            $this->access->assertNotLastOwner($conversation, (int) $participant->app_user_id);
        }

        $targetName = $participant->user?->name;
        $targetUserId = (int) $participant->app_user_id;

        $participant->update([
            'status' => MessengerParticipant::STATUS_REMOVED,
            'left_at' => now(),
        ]);

        $this->syncOwner($conversation);

        $this->audit->log($user, 'messenger.participant.removed', 'success', 'participant', $participant->id, null, [
            'conversation_id' => $conversation->id,
            'user_id' => $participant->app_user_id,
        ]);

        $freshConversation = $conversation->fresh(['participants.user:id,name,user_name,avatar_path,updated_at']);
        $this->messages->createSystemMessage(
            $freshConversation,
            $user,
            'member_removed',
            sprintf('%s removed %s from the group.', $user->name, $targetName ?? 'a member'),
            [
                'actor_user_id' => $user->id,
                'actor_name' => $user->name,
                'target_user_id' => $targetUserId,
                'target_name' => $targetName,
            ],
        );

        $this->conversations->broadcastUpdate($freshConversation, 'participants');
    }

    public function leave(User $user, MessengerConversation $conversation): void
    {
        $participant = $this->access->assertConversationAccessible($user, $conversation);

        if ($participant->role === 'owner') {
            $this->access->assertNotLastOwner($conversation, (int) $user->id);
        }

        $participant->update([
            'status' => MessengerParticipant::STATUS_LEFT,
            'left_at' => now(),
        ]);

        $this->syncOwner($conversation);

        $this->audit->log($user, 'messenger.participant.left', 'success', 'participant', $participant->id, null, [
            'conversation_id' => $conversation->id,
        ]);

        $this->conversations->broadcastUpdate($conversation->fresh(), 'participants');
    }

    /**
     * Keep the conversation's owner pointer aligned with the active owner
     * participant after role changes, removals, and leaves.
     */
    private function syncOwner(MessengerConversation $conversation): void
    {
        $ownerId = MessengerParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('status', MessengerParticipant::STATUS_ACTIVE)
            ->where('role', 'owner')
            ->orderBy('id')
            ->value('app_user_id');

        if ($ownerId !== null) {
            $conversation->update(['owner_user_id' => (int) $ownerId]);
        }
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            'owner' => 'Owner',
            'admin' => 'Admin',
            'moderator' => 'Moderator',
            default => 'Member',
        };
    }
}

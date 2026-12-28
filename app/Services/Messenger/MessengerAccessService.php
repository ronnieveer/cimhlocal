<?php

namespace App\Services\Messenger;

use App\Models\MessengerConversation;
use App\Models\MessengerGroupPermission;
use App\Models\MessengerParticipant;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class MessengerAccessService
{
    public function assertConversationAccessible(User $user, MessengerConversation $conversation): MessengerParticipant
    {
        if ((int) $conversation->status === MessengerConversation::STATUS_DELETED) {
            throw (new ModelNotFoundException)->setModel(MessengerConversation::class, [$conversation->id]);
        }

        if ($conversation->type === 'saved') {
            if ((int) $conversation->saved_owner_key !== (int) $user->id) {
                throw new AuthorizationException('You cannot access this conversation.');
            }
        }

        $participant = MessengerParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('app_user_id', $user->id)
            ->first();

        if (! $participant || (int) $participant->status !== MessengerParticipant::STATUS_ACTIVE) {
            throw new AuthorizationException('You cannot access this conversation.');
        }

        return $participant;
    }

    public function activeParticipant(User $user, MessengerConversation $conversation): ?MessengerParticipant
    {
        return MessengerParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('app_user_id', $user->id)
            ->where('status', MessengerParticipant::STATUS_ACTIVE)
            ->first();
    }

    public function assertCanManageConversation(User $user, MessengerConversation $conversation, ?string $permissionKey = null): MessengerParticipant
    {
        $participant = $this->assertConversationAccessible($user, $conversation);

        // Group administration is intentionally limited to owners and admins.
        // Granular group permissions are retained for display/message moderation
        // only; they do not grant member management, settings, or wallpaper
        // changes even when a row happens to exist in messenger_group_permissions.
        if ($this->isAdminRole($participant->role)) {
            return $participant;
        }

        throw new AuthorizationException('You do not have permission to perform this action.');
    }

    public function isAdminRole(string $role): bool
    {
        return in_array($role, ['owner', 'admin'], true);
    }

    public function hasGroupPermission(MessengerConversation $conversation, string $role, string $permissionKey): bool
    {
        if ($role === 'owner') {
            return true;
        }

        $permission = MessengerGroupPermission::query()
            ->where('conversation_id', $conversation->id)
            ->where('role', $role)
            ->where('permission_key', $permissionKey)
            ->first();

        if ($permission === null) {
            return false;
        }

        return (bool) $permission->allowed;
    }

    public function assertCanEditMessage(User $user, MessengerConversation $conversation, MessengerParticipant $participant, int $senderUserId): void
    {
        if ((int) $senderUserId === (int) $user->id) {
            return;
        }

        throw new AuthorizationException('You can only edit your own messages.');
    }

    public function assertCanDeleteMessage(User $user, MessengerConversation $conversation, MessengerParticipant $participant, int $senderUserId): void
    {
        if ((int) $senderUserId === (int) $user->id) {
            return;
        }

        if (in_array($participant->role, ['owner', 'admin'], true)) {
            return;
        }

        if ($this->hasGroupPermission($conversation, $participant->role, 'message.delete_others')) {
            return;
        }

        throw new AuthorizationException('You do not have permission to delete this message.');
    }

    public function assertNotLastOwner(MessengerConversation $conversation, int $userId): void
    {
        $isOwner = MessengerParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('app_user_id', $userId)
            ->where('status', MessengerParticipant::STATUS_ACTIVE)
            ->where('role', 'owner')
            ->exists();

        if (! $isOwner) {
            return;
        }

        $ownerCount = MessengerParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('status', MessengerParticipant::STATUS_ACTIVE)
            ->where('role', 'owner')
            ->count();

        if ($ownerCount <= 1) {
            throw new AuthorizationException('The last owner cannot leave or be demoted.');
        }
    }

    public function permissionsFor(User $user, MessengerConversation $conversation, ?MessengerParticipant $participant = null): array
    {
        $participant ??= $this->activeParticipant($user, $conversation);

        if (! $participant) {
            return [];
        }

        $role = $participant->role;
        $keys = ['group.invite', 'group.remove', 'group.rename', 'message.delete_others'];
        $map = [];
        foreach ($keys as $key) {
            $map[$key] = $this->hasGroupPermission($conversation, $role, $key);
        }

        return $map;
    }
}

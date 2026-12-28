<?php

namespace App\Services\Messenger;

use App\Models\MessengerMessage;
use App\Models\MessengerNotification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class MessengerNotificationService
{
    public function __construct(private readonly MessengerAuditService $audit) {}

    public function list(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);

        $paginator = MessengerNotification::query()
            ->where('app_user_id', $user->id)
            ->with([
                'conversation:id,title,type',
                'message:id,conversation_id,sender_user_id,body,status',
                'message.sender:id,name,user_name',
            ])
            ->orderByDesc('id')
            ->paginate($perPage);

        $paginator->getCollection()->transform(function (MessengerNotification $notification): array {
            $message = $notification->message;
            $conversation = $notification->conversation;

            return [
                'id' => $notification->id,
                'notification_id' => $notification->id,
                'conversation_id' => $notification->conversation_id,
                'conversation_title' => $conversation?->title,
                'conversation_type' => $conversation?->type,
                'message_id' => $notification->message_id,
                'sender_name' => $message?->sender?->name,
                'message_preview' => $message && $message->status !== MessengerMessage::STATUS_DELETED
                    ? mb_substr(trim((string) $message->body), 0, 140)
                    : null,
                'type' => $notification->type,
                'channel' => $notification->channel,
                'status' => $notification->status,
                'read_at' => $notification->read_at,
                'created_at' => $notification->createdDateTime,
            ];
        });

        return $paginator;
    }

    public function markRead(User $user, MessengerNotification $notification): MessengerNotification
    {
        if ((int) $notification->app_user_id !== (int) $user->id) {
            throw ValidationException::withMessages(['notification' => 'Notification not found.']);
        }

        $notification->update([
            'status' => MessengerNotification::STATUS_READ,
            'read_at' => now(),
        ]);

        $this->audit->log($user, 'messenger.notification.read', 'success', 'notification', $notification->id);

        return $notification->fresh();
    }

    public function markAllRead(User $user): int
    {
        $updated = MessengerNotification::query()
            ->where('app_user_id', $user->id)
            ->where('status', '!=', MessengerNotification::STATUS_READ)
            ->update([
                'status' => MessengerNotification::STATUS_READ,
                'read_at' => now(),
                'modifiedUser' => $user->id,
                'modifiedDateTime' => now(),
            ]);

        $this->audit->log($user, 'messenger.notification.read_all', 'success', 'notification', null, null, ['count' => $updated]);

        return $updated;
    }
}

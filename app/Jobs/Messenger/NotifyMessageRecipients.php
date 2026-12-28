<?php

namespace App\Jobs\Messenger;

use App\Events\Messenger\NotificationCreated;
use App\Models\MessengerConversation;
use App\Models\MessengerMessage;
use App\Models\MessengerNotification;
use App\Models\MessengerParticipant;
use App\Models\MessengerUserPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class NotifyMessageRecipients implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly int $messageId, public readonly int $senderUserId) {}

    public function handle(): void
    {
        $message = MessengerMessage::query()
            ->select(['id', 'conversation_id', 'sender_user_id', 'status', 'body', 'mentions'])
            ->with('sender:id,name,user_name')
            ->find($this->messageId);

        if ($message === null) {
            return;
        }

        $conversation = MessengerConversation::query()
            ->select(['id', 'title', 'type', 'status'])
            ->find((int) $message->conversation_id);

        if ($conversation === null || (int) $conversation->status !== MessengerConversation::STATUS_ACTIVE) {
            return;
        }

        $recipientIds = MessengerParticipant::query()
            ->where('conversation_id', (int) $message->conversation_id)
            ->where('status', MessengerParticipant::STATUS_ACTIVE)
            ->where('app_user_id', '!=', $this->senderUserId)
            ->pluck('app_user_id')
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $mentions = collect($message->mentions ?? []);
        $mentionsAll = $mentions->contains(static fn ($mention): bool => is_array($mention) && ! empty($mention['all']));
        $senderName = $message->sender?->name ?: 'Someone';
        $messagePreview = mb_substr(trim((string) $message->body), 0, 140);

        $mutedPreferences = MessengerUserPreference::query()
            ->whereIn('app_user_id', $recipientIds->all())
            ->whereIn('conversation_id', [0, (int) $message->conversation_id])
            ->where('preference_key', 'muted')
            ->get()
            ->groupBy(static fn (MessengerUserPreference $preference): int => (int) $preference->app_user_id);

        foreach ($recipientIds as $recipientId) {
            $recipientPreferences = $mutedPreferences->get($recipientId);
            $conversationMuted = $recipientPreferences?->firstWhere('conversation_id', (int) $message->conversation_id)
                ?? $recipientPreferences?->firstWhere('conversation_id', 0);

            if ($conversationMuted && filter_var($conversationMuted->value, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }

            $isMentioned = $mentionsAll || $mentions->contains(
                static fn ($mention): bool => is_array($mention) && (int) ($mention['user_id'] ?? 0) === $recipientId,
            );
            $type = $isMentioned ? 'mention' : 'message';

            try {
                $notification = DB::transaction(function () use ($recipientId, $message, $type): ?MessengerNotification {
                    $existing = MessengerNotification::query()
                        ->where('app_user_id', $recipientId)
                        ->where('conversation_id', (int) $message->conversation_id)
                        ->where('message_id', (int) $message->id)
                        ->where('channel', 'in_app')
                        ->lockForUpdate()
                        ->first();

                    if ($existing !== null) {
                        if ($type === 'mention' && $existing->type !== 'mention') {
                            $existing->update(['type' => 'mention']);
                        }

                        return null;
                    }

                    $notification = new MessengerNotification;
                    $notification->app_user_id = $recipientId;
                    $notification->conversation_id = (int) $message->conversation_id;
                    $notification->message_id = (int) $message->id;
                    $notification->channel = 'in_app';
                    $notification->type = $type;
                    $notification->status = MessengerNotification::STATUS_PENDING;
                    $notification->save();

                    $notification->status = MessengerNotification::STATUS_SENT;
                    $notification->sent_at = now();
                    $notification->save();

                    return $notification;
                });
            } catch (QueryException $exception) {
                $duplicate = in_array($exception->getCode(), ['23000', '23505'], true)
                    || str_contains(strtolower($exception->getMessage()), 'duplicate')
                    || str_contains(strtolower($exception->getMessage()), 'unique');

                if (! $duplicate) {
                    throw $exception;
                }

                continue;
            }

            if ($notification !== null) {
                event(new NotificationCreated($recipientId, [
                    'notification_id' => (int) $notification->id,
                    'conversation_id' => (int) $message->conversation_id,
                    'conversation_title' => $conversation->title,
                    'conversation_type' => $conversation->type,
                    'sender_name' => $senderName,
                    'message_preview' => $messagePreview,
                    'message_id' => (int) $message->id,
                    'type' => $type,
                    'channel' => 'in_app',
                    'status' => (int) $notification->status,
                    'read_at' => null,
                    'created_at' => $notification->createdDateTime?->toIso8601String(),
                ]));
            }
        }
    }
}

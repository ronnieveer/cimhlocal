<?php

namespace App\Services\Messenger;

use App\Events\Messenger\ReadStateUpdated;
use App\Events\Messenger\TypingStarted;
use App\Models\MessengerConversation;
use App\Models\MessengerMessage;
use App\Models\MessengerReadState;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class MessengerReadStateService
{
    public function __construct(
        private readonly MessengerAccessService $access,
        private readonly MessengerAuditService $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function show(User $user, MessengerConversation $conversation): array
    {
        $this->access->assertConversationAccessible($user, $conversation);

        $state = MessengerReadState::query()
            ->where('conversation_id', $conversation->id)
            ->where('app_user_id', $user->id)
            ->first();

        return [
            'conversation_id' => $conversation->id,
            'last_read_message_id' => $state?->last_read_message_id,
            'last_read_at' => $state?->last_read_at,
            'unread_count' => (int) ($state?->unread_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function markRead(User $user, MessengerConversation $conversation, int $lastReadMessageId): array
    {
        $this->access->assertConversationAccessible($user, $conversation);

        $message = MessengerMessage::query()
            ->where('id', $lastReadMessageId)
            ->where('conversation_id', $conversation->id)
            ->first();

        if (! $message) {
            throw ValidationException::withMessages(['last_read_message_id' => 'Message does not belong to this conversation.']);
        }

        $state = MessengerReadState::updateOrCreate(
            ['conversation_id' => $conversation->id, 'app_user_id' => $user->id],
            [
                'last_read_message_id' => $message->id,
                'last_read_at' => now(),
                'unread_count' => 0,
            ],
        );

        $this->audit->log($user, 'messenger.read.marked', 'success', 'conversation', $conversation->id, null, [
            'last_read_message_id' => $message->id,
        ]);

        if (class_exists(ReadStateUpdated::class)) {
            event(new ReadStateUpdated($conversation->id, [
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
                'last_read_message_id' => $message->id,
                'last_read_at' => $state->last_read_at?->toISOString(),
                'unread_count' => (int) $state->unread_count,
            ], [(int) $user->id]));
        }

        return [
            'conversation_id' => $conversation->id,
            'last_read_message_id' => $state->last_read_message_id,
            'last_read_at' => $state->last_read_at,
            'unread_count' => (int) $state->unread_count,
        ];
    }

    public function typing(User $user, MessengerConversation $conversation): void
    {
        $this->access->assertConversationAccessible($user, $conversation);

        $throttleSeconds = max((int) config('messenger.typing_throttle_seconds', 2), 0);
        if ($throttleSeconds > 0) {
            $key = 'messenger:typing:'.$conversation->id.':'.$user->id;
            $cache = cache();
            if ($cache->has($key)) {
                return;
            }
            $cache->put($key, true, now()->addSeconds($throttleSeconds));
        }

        if (class_exists(TypingStarted::class)) {
            event(new TypingStarted($conversation->id, [
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
                'name' => $user->name,
            ]));
        }
    }
}

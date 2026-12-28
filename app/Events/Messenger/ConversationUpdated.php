<?php

namespace App\Events\Messenger;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class ConversationUpdated implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<int, int>  $userIds
     */
    public function __construct(
        public readonly int $conversationId,
        public readonly array $payload,
        public readonly array $userIds = [],
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('conversation.'.$this->conversationId)];

        foreach (array_unique($this->userIds) as $userId) {
            if ((int) $userId > 0) {
                $channels[] = new PrivateChannel('user.'.(int) $userId);
            }
        }

        return $channels;
    }
}

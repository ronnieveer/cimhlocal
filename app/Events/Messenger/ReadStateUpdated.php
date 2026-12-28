<?php

namespace App\Events\Messenger;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class ReadStateUpdated implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;

    /**
     * @param  array<string, int|string|null>  $payload
     * @param  array<int, int>  $userIds
     */
    public function __construct(public readonly int $conversationId, public readonly array $payload, public readonly array $userIds = []) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('conversation.'.$this->conversationId)];
        foreach ($this->userIds as $userId) {
            $channels[] = new PrivateChannel('user.'.(int) $userId);
        }

        return $channels;
    }
}

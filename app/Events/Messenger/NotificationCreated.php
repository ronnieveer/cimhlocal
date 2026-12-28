<?php

namespace App\Events\Messenger;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;

class NotificationCreated implements ShouldBroadcast
{
    use Dispatchable;
    use InteractsWithSockets;

    /**
     * @param  array<string, int|string|null>  $payload
     */
    public function __construct(public readonly int $userId, public readonly array $payload) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.'.$this->userId)];
    }

    /**
     * Broadcast the notification fields directly. Without this, Laravel wraps
     * them under the public `payload` property and the client cannot read the
     * notification id, sender or timestamp.
     *
     * @return array<string, int|string|null>
     */
    public function broadcastWith(): array
    {
        return $this->payload;
    }
}

<?php

namespace App\Events\Messenger;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserProfileUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  array<int, int>  $recipientUserIds
     * @param  array<string, mixed>  $user
     */
    public function __construct(
        public array $recipientUserIds,
        public array $user,
    ) {}

    public function broadcastOn(): array
    {
        return collect($this->recipientUserIds)
            ->map(fn ($id) => new PrivateChannel('user.'.$id))
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'UserProfileUpdated';
    }

    public function broadcastWith(): array
    {
        return [
            'user' => $this->user,
        ];
    }
}

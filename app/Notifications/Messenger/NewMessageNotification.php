<?php

namespace App\Notifications\Messenger;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, int|null>  $data
     */
    public function __construct(public readonly array $data) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, int|null>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'conversation_id' => isset($this->data['conversation_id']) ? (int) $this->data['conversation_id'] : null,
            'message_id' => isset($this->data['message_id']) ? (int) $this->data['message_id'] : null,
            'notification_id' => isset($this->data['notification_id']) ? (int) $this->data['notification_id'] : null,
        ];
    }

    /**
     * @return array<string, int|null>
     */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}

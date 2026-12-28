<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessengerNotification extends Model
{
    use Auditable;

    public const STATUS_PENDING = 1;

    public const STATUS_SENT = 2;

    public const STATUS_READ = 3;

    public const STATUS_FAILED = 4;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_notifications';

    protected $fillable = [
        'app_user_id',
        'conversation_id',
        'message_id',
        'channel',
        'type',
        'status',
        'read_at',
        'sent_at',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'app_user_id' => 'integer',
            'conversation_id' => 'integer',
            'message_id' => 'integer',
            'status' => 'integer',
            'read_at' => 'datetime',
            'sent_at' => 'datetime',
            'createdUser' => 'integer',
            'modifiedUser' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'app_user_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(MessengerConversation::class, 'conversation_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(MessengerMessage::class, 'message_id');
    }
}

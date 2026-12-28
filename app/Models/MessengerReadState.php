<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessengerReadState extends Model
{
    use Auditable;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_read_states';

    protected $fillable = [
        'conversation_id',
        'app_user_id',
        'last_read_message_id',
        'last_read_at',
        'unread_count',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'conversation_id' => 'integer',
            'app_user_id' => 'integer',
            'last_read_message_id' => 'integer',
            'last_read_at' => 'datetime',
            'unread_count' => 'integer',
            'createdUser' => 'integer',
            'modifiedUser' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(MessengerConversation::class, 'conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'app_user_id');
    }

    public function lastReadMessage(): BelongsTo
    {
        return $this->belongsTo(MessengerMessage::class, 'last_read_message_id');
    }
}

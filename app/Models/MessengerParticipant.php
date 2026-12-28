<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessengerParticipant extends Model
{
    use Auditable;

    public const STATUS_REMOVED = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_LEFT = 2;

    public const STATUS_INVITED = 3;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_participants';

    protected $fillable = [
        'conversation_id',
        'app_user_id',
        'role',
        'status',
        'joined_at',
        'left_at',
        'invited_by',
        'version',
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
            'status' => 'integer',
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
            'invited_by' => 'integer',
            'version' => 'integer',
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

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessengerConversation extends Model
{
    use Auditable;

    public const STATUS_DELETED = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_ARCHIVED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_conversations';

    protected $fillable = [
        'type',
        'title',
        'description',
        'avatar_path',
        'status',
        'owner_user_id',
        'saved_owner_key',
        'ticket_reference',
        'retention_policy_id',
        'message_retention_days',
        'last_message_at',
        'version',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'owner_user_id' => 'integer',
            'saved_owner_key' => 'integer',
            'retention_policy_id' => 'integer',
            'message_retention_days' => 'integer',
            'last_message_at' => 'datetime',
            'version' => 'integer',
            'createdUser' => 'integer',
            'modifiedUser' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'createdUser');
    }

    public function retentionPolicy(): BelongsTo
    {
        return $this->belongsTo(MessengerRetentionPolicy::class, 'retention_policy_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(MessengerParticipant::class, 'conversation_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MessengerMessage::class, 'conversation_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessengerAttachment::class, 'conversation_id');
    }

    public function readStates(): HasMany
    {
        return $this->hasMany(MessengerReadState::class, 'conversation_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(MessengerNotification::class, 'conversation_id');
    }

    public function pins(): HasMany
    {
        return $this->hasMany(MessengerPinnedMessage::class, 'conversation_id');
    }

    public function groupPermissions(): HasMany
    {
        return $this->hasMany(MessengerGroupPermission::class, 'conversation_id');
    }

    public function ticketLinks(): HasMany
    {
        return $this->hasMany(MessengerTicketLink::class, 'conversation_id');
    }
}

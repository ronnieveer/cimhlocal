<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessengerMessage extends Model
{
    use Auditable;

    public const STATUS_SENT = 1;

    public const STATUS_EDITED = 2;

    public const STATUS_DELETED = 3;

    public const TYPE_USER = 'user';

    public const TYPE_SYSTEM = 'system';

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_messages';

    protected $fillable = [
        'conversation_id',
        'sender_user_id',
        'type',
        'body',
        'reply_to_message_id',
        'forwarded_from_message_id',
        'visibility',
        'status',
        'version',
        'edited_at',
        'deleted_at',
        'client_request_id',
        'search_vector',
        'mentions',
        'metadata',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'conversation_id' => 'integer',
            'sender_user_id' => 'integer',
            'reply_to_message_id' => 'integer',
            'forwarded_from_message_id' => 'integer',
            'status' => 'integer',
            'version' => 'integer',
            'mentions' => 'array',
            'metadata' => 'array',
            'edited_at' => 'datetime',
            'deleted_at' => 'datetime',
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

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function replyParent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_message_id');
    }

    public function forwardedParent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'forwarded_from_message_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(MessengerMessageRevision::class, 'message_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessengerAttachment::class, 'message_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessengerMessageReaction::class, 'message_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(MessengerNotification::class, 'message_id');
    }

    public function pins(): HasMany
    {
        return $this->hasMany(MessengerPinnedMessage::class, 'message_id');
    }
}

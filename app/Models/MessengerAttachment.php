<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessengerAttachment extends Model
{
    use Auditable;

    public const STATUS_PENDING = 1;

    public const STATUS_ATTACHED = 2;

    public const STATUS_DELETED = 3;

    public const STATUS_MISSING = 4;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_attachments';

    protected $fillable = [
        'message_id',
        'conversation_id',
        'uploader_user_id',
        'storage_disk',
        'storage_path',
        'original_filename',
        'mime_type',
        'extension',
        'size_bytes',
        'kind',
        'checksum',
        'status',
        'version',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'message_id' => 'integer',
            'conversation_id' => 'integer',
            'uploader_user_id' => 'integer',
            'size_bytes' => 'integer',
            'status' => 'integer',
            'version' => 'integer',
            'createdUser' => 'integer',
            'modifiedUser' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(MessengerMessage::class, 'message_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(MessengerConversation::class, 'conversation_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_user_id');
    }
}

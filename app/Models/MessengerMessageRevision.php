<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessengerMessageRevision extends Model
{
    use Auditable;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_message_revisions';

    protected $fillable = [
        'message_id',
        'body',
        'version',
        'edited_by',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'message_id' => 'integer',
            'version' => 'integer',
            'edited_by' => 'integer',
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

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }
}

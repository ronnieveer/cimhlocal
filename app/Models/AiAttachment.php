<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A file a user attached to an assistant message. Files are stored on a private
 * disk under a random path; the token is the only handle exposed to clients and
 * the download endpoint re-checks ownership before streaming the file.
 */
class AiAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ai_message_id',
        'ai_conversation_id',
        'token',
        'disk',
        'path',
        'original_name',
        'mime',
        'size',
        'expires_at',
    ];

    protected $hidden = [
        'user_id',
        'ai_message_id',
        'ai_conversation_id',
        'disk',
        'path',
    ];

    protected $casts = [
        'size' => 'integer',
        'expires_at' => 'datetime',
    ];

    protected $appends = [
        'url',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(AiMessage::class, 'ai_message_id', 'id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'ai_conversation_id', 'id');
    }

    public function getUrlAttribute(): string
    {
        return url('/api/ai/attachments/'.$this->token);
    }
}

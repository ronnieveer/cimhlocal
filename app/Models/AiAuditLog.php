<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAuditLog extends Model
{
    use HasFactory;

    protected $table = 'ai_audit_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'conversation_id',
        'permission_checked',
        'tool_name',
        'request_summary',
        'success',
    ];

    protected $casts = [
        'success' => 'boolean',
        'created_at' => 'datetime',
        'conversation_id' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class);
    }
}

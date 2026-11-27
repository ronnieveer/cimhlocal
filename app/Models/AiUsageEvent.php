<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsageEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ai_usage_events';

    protected $fillable = [
        'user_id',
        'conversation_id',
        'provider',
        'model',
        'prompt_version',
        'route_type',
        'cache_status',
        'input_tokens',
        'output_tokens',
        'total_tokens',
        'duration_ms',
        'queued_ms',
        'success',
        'error_type',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'conversation_id' => 'integer',
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'total_tokens' => 'integer',
        'duration_ms' => 'integer',
        'queued_ms' => 'integer',
        'success' => 'boolean',
        'created_at' => 'datetime',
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

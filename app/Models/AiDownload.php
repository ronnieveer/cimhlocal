<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDownload extends Model
{
    use HasFactory;

    protected $table = 'ai_downloads';

    public const UPDATED_AT = null;

    protected $fillable = [
        'token',
        'user_id',
        'permission_required',
        'filename',
        'disk',
        'path',
        'content_type',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiDocumentVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'version',
        'stored_name',
        'size_bytes',
        'checksum',
        'status',
        'error_message',
        'processing_started_at',
        'processed_at',
    ];

    protected $hidden = [
        'stored_name',
        'checksum',
        'error_message',
    ];

    protected $casts = [
        'version' => 'integer',
        'size_bytes' => 'integer',
        'processing_started_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(AiDocument::class, 'document_id');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(AiDocumentChunk::class, 'document_version_id');
    }
}

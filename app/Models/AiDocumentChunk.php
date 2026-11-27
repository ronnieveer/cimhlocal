<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDocumentChunk extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'document_version_id',
        'chunk_index',
        'content',
        'char_count',
        'qdrant_id',
        'created_at',
    ];

    protected $hidden = [
        'content',
    ];

    protected $casts = [
        'chunk_index' => 'integer',
        'char_count' => 'integer',
        'created_at' => 'datetime',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(AiDocumentVersion::class, 'document_version_id');
    }
}

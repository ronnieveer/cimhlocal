<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDocumentJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_id',
        'document_version_id',
        'status',
        'attempts',
        'error_message',
        'processed_at',
    ];

    protected $hidden = [
        'error_message',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'processed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(AiDocument::class, 'document_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(AiDocumentVersion::class, 'document_version_id');
    }
}

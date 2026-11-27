<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'version_count',
        'extension',
        'mime_type',
        'size_bytes',
        'checksum',
        'storage_disk',
        'storage_path',
        'status',
        'visibility',
        'roles',
        'uploaded_by',
        'error_message',
    ];

    protected $hidden = [
        'checksum',
        'storage_disk',
        'storage_path',
        'error_message',
    ];

    protected $casts = [
        'roles' => 'array',
        'size_bytes' => 'integer',
        'version_count' => 'integer',
    ];

    public function versions(): HasMany
    {
        return $this->hasMany(AiDocumentVersion::class, 'document_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

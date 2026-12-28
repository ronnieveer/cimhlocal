<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessengerAuditLog extends Model
{
    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = null;

    protected $table = 'messenger_audit_logs';

    protected $fillable = [
        'actor_user_id',
        'action',
        'subject_type',
        'subject_id',
        'result',
        'error_code',
        'context',
        'createdDateTime',
    ];

    protected function casts(): array
    {
        return [
            'actor_user_id' => 'integer',
            'context' => 'array',
            'createdDateTime' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}

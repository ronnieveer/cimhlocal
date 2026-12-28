<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class MessengerSyncJob extends Model
{
    use Auditable;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_sync_jobs';

    protected $fillable = [
        'operation',
        'subject_type',
        'subject_id',
        'status',
        'attempts',
        'next_attempt_at',
        'last_error_code',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'subject_id' => 'integer',
            'status' => 'integer',
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'createdUser' => 'integer',
            'modifiedUser' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }
}

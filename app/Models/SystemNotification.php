<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemNotification extends Model
{
    public const TYPE_TASK_ASSIGNED = 'task_assigned';

    public const TYPE_TASK_COMPLETED = 'task_completed';

    public const TYPE_REMINDER = 'reminder';

    public const TYPE_ACTIVITY = 'activity';

    public const TYPE_MAINTENANCE = 'maintenance';

    public const TYPE_SYSTEM = 'system';

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'action_url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessengerRetentionPolicy extends Model
{
    use Auditable;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'messenger_retention_policies';

    protected $fillable = [
        'name',
        'applies_to_type',
        'message_retention_days',
        'attachment_retention_days',
        'revision_retention_days',
        'delete_on_conversation_delete',
        'legal_hold',
        'backup_delete_after_days',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'message_retention_days' => 'integer',
            'attachment_retention_days' => 'integer',
            'revision_retention_days' => 'integer',
            'delete_on_conversation_delete' => 'boolean',
            'legal_hold' => 'boolean',
            'backup_delete_after_days' => 'integer',
            'createdUser' => 'integer',
            'modifiedUser' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(MessengerConversation::class, 'retention_policy_id');
    }
}

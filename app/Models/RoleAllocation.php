<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleAllocation extends Model
{
    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'user_role_details';

    protected $primaryKey = 'userRoleDetailID';

    protected $fillable = [
        'userRoleID',
        'formButtonAllocationID',
        'status',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'userRoleID', 'userRoleID');
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(FormButtonAllocation::class, 'formButtonAllocationID', 'formButtonAllocationID');
    }
}

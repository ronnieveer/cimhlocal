<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    // Soft-delete lifecycle: rows are never removed, only re-flagged
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'user_role_master';

    protected $primaryKey = 'userRoleID';

    protected $fillable = [
        'userRoleName',
        'ISDefault',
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

    public function isDefault(): bool
    {
        // Null-safe: the column may be absent when the relation was eager
        // loaded with a restricted column list.
        return strtoupper((string) ($this->ISDefault ?? '')) === 'Y';
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(RoleAllocation::class, 'userRoleID', 'userRoleID');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id', 'userRoleID');
    }
}

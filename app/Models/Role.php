<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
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
        return strtoupper((string) $this->ISDefault) === 'Y';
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
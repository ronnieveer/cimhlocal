<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierMaster extends Model
{
    use Auditable;

    // Soft-delete lifecycle: rows are never removed, only re-flagged
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'supplier_master';

    protected $primaryKey = 'SupplierID';

    protected $fillable = [
        'SupplierName',
        'SupplierAddress',
        'City',
        'Pincode',
        'ContactPersonName',
        'ContactPersonDesignation',
        'ContactPersonPhone1',
        'ContactPersonPhone2',
        'ContactPersonEmail',
        'bankName',
        'branchname',
        'accno',
        'ifsccode',
        'panno',
        'adharno',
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
            'Pincode' => 'integer',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    /**
     * User who last updated the record (left-join equivalent: nullable FK).
     */
    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

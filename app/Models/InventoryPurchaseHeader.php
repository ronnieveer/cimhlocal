<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryPurchaseHeader extends Model
{
    use Auditable;

    public const STATUS_DELETED = 0;

    public const STATUS_COMPLETE = 1;

    public const STATUS_DRAFT = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'inv_purchase_header';

    protected $primaryKey = 'invPurchaseID';

    protected $fillable = [
        'purchaseDate',
        'supplierID',
        'supplierBillNo',
        'supplierBillDate',
        'noOfItems',
        'supplierGrossAmount',
        'supplierLessAmount',
        'supplierAddAmount',
        'supplierNetAmount',
        'departmentID',
        'centerID',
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
            'version' => 'integer',
            'purchaseDate' => 'date',
            'supplierBillDate' => 'date',
            'supplierGrossAmount' => 'decimal:2',
            'supplierLessAmount' => 'decimal:2',
            'supplierAddAmount' => 'decimal:2',
            'supplierNetAmount' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(InventoryPurchaseDetail::class, 'invPurchaseID', 'invPurchaseID');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SupplierMaster::class, 'supplierID', 'SupplierID');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(CenterMaster::class, 'centerID', 'CenterID');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(DepartmentMaster::class, 'departmentID', 'departmentID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

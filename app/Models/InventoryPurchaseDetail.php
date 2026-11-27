<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryPurchaseDetail extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'inv_purchase_detail';

    protected $primaryKey = 'invPurchaseDetailID';

    protected $fillable = [
        'invPurchaseID',
        'medicineID',
        'pack',
        'quantity',
        'batchNo',
        'expiryDate',
        'mrp',
        'rate',
        'amount',
        'taxPercent',
        'issuedQty',
        'inStockQty',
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
            'quantity' => 'integer',
            'issuedQty' => 'integer',
            'inStockQty' => 'integer',
            'mrp' => 'decimal:2',
            'rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'taxPercent' => 'decimal:2',
            'expiryDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(InventoryPurchaseHeader::class, 'invPurchaseID', 'invPurchaseID');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(MedicineMaster::class, 'medicineID', 'medicineMasterID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

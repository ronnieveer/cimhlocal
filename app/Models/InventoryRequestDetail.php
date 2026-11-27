<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryRequestDetail extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'inv_requestfromcenter_detail';

    protected $primaryKey = 'invRequestDetailID';

    protected $fillable = [
        'invRequestID',
        'medicineID',
        'quantity',
        'issuedQty',
        'pendingQty',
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
            'pendingQty' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(InventoryRequestHeader::class, 'invRequestID', 'invRequestID');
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

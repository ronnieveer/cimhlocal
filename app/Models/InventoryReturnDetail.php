<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryReturnDetail extends Model
{
    use Auditable;

    public const STATUS_DELETED = 0;

    public const STATUS_ACTIVE = 1;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'inv_return_detail';

    protected $primaryKey = 'invReturnDetailID';

    protected $fillable = [
        'invReturnID',
        'medicineID',
        'batchNo',
        'expiryDate',
        'quantity',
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
            'expiryDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(InventoryReturnHeader::class, 'invReturnID', 'invReturnID');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(MedicineMaster::class, 'medicineID', 'medicineID');
    }
}

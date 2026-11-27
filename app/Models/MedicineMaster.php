<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineMaster extends Model
{
    use Auditable;

    // Soft-delete lifecycle: rows are never removed, only re-flagged
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'medicine_master';

    protected $primaryKey = 'medicineMasterID';

    protected $fillable = [
        'medicineCategoryID',
        'medicineTypeID',
        'medicineName',
        'medicineVolume',
        'medicinePackage',
        'medicineQty',
        'medicineRate',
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
            'medicineQty' => 'integer',
            'medicineRate' => 'decimal:2',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    /**
     * Parent medicine category of the medicine (nullable FK -> medicine_category_master).
     */
    public function medicineCategory(): BelongsTo
    {
        return $this->belongsTo(MedicineCategoryMaster::class, 'medicineCategoryID', 'medicineCategoryID');
    }

    /**
     * Medicine type of the medicine (nullable FK -> medicinetype_master).
     */
    public function medicineType(): BelongsTo
    {
        return $this->belongsTo(MedicineTypeMaster::class, 'medicineTypeID', 'medicineTypeID');
    }

    /**
     * User who last updated the record (left-join equivalent: nullable FK).
     */
    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

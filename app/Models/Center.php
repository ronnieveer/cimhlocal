<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Center extends Model
{
    use Auditable;

    // Soft-delete lifecycle: rows are never removed, only re-flagged
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'center_master';

    protected $primaryKey = 'centerID';

    protected $fillable = [
        'centerName',
        'locationID',
        'companyMasterID',
        'maxCapacity',
        'centerAddr',
        'centerPincode',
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
            'maxCapacity' => 'integer',
            'centerPincode' => 'integer',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    /**
     * Parent location of the center (nullable FK -> location_master).
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(LocationMaster::class, 'locationID', 'locationID');
    }

    /**
     * Company this center belongs to (FK -> company_master.companyID).
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyMaster::class, 'companyMasterID', 'companyID');
    }

    /**
     * User who last updated the record (left-join equivalent: nullable FK).
     */
    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

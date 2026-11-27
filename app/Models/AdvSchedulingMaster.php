<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvSchedulingMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'adv_scheduling_master';

    protected $primaryKey = 'advSchedulingMasterID';

    protected $fillable = [
        'empID', 'advAmtTaken', 'advAmtTakenDate', 'returnAmtPerMonth', 'fromDate', 'toDate',
        'revisedDate', 'remark', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'advAmtTaken' => 'decimal:2',
            'returnAmtPerMonth' => 'decimal:2',
            'advAmtTakenDate' => 'date',
            'fromDate' => 'date',
            'toDate' => 'date',
            'revisedDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(AdvSchedulingDetail::class, 'advSchedulingMasterID', 'advSchedulingMasterID');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

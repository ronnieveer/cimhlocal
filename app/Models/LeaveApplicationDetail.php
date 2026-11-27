<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveApplicationDetail extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'leave_application_details';

    protected $primaryKey = 'leaveAppID';

    protected $fillable = [
        'empID',
        'leaveTypeID',
        'fromDate',
        'toDate',
        'totalLeaves',
        'leaveDays',
        'pendingCL',
        'clGiven',
        'noOfDays',
        'remark',
        'lastContractPendingCL',
        'lastContractPendingCLStatus',
        'approvedBy',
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
            'totalLeaves' => 'integer',
            'fromDate' => 'date',
            'toDate' => 'date',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveTypeMaster::class, 'leaveTypeID', 'leaveTypeID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MonthlySalaryTransaction extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'monthly_salary_transaction_master';

    protected $primaryKey = 'salTransactionID';

    protected $fillable = [
        'empID', 'empSalMasterID', 'month', 'year', 'salaryDate', 'salCreatedDate',
        'monthDays', 'basicSalAmt', 'DA', 'CONV', 'totalLeaves', 'clGiven', 'workingDays',
        'leaveDeduction', 'totalLateMarks', 'lateMarksDeduction', 'grossSal', 'PFAmt',
        'PTAmt', 'esic', 'AdvCuttingAmt', 'AutoAdvCuttingAmt', 'otherDeduction', 'LWF',
        'remainingCLAdd', 'CLDaySal', 'extraCash', 'netSal', 'arrielsFrmDT', 'arrielsToDT',
        'arrielsDays', 'finalArrielsDays', 'arrielPerDaySalAmt', 'finalArrielAmt',
        'salarystatus', 'salaryRemaks', 'remarkStatus', 'status',
        'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'month' => 'integer',
            'year' => 'integer',
            'salaryDate' => 'date',
            'salCreatedDate' => 'date',
            'arrielsFrmDT' => 'date',
            'arrielsToDT' => 'date',
            'basicSalAmt' => 'decimal:2',
            'DA' => 'decimal:2',
            'CONV' => 'decimal:2',
            'totalLeaves' => 'decimal:2',
            'clGiven' => 'decimal:1',
            'workingDays' => 'decimal:1',
            'leaveDeduction' => 'decimal:2',
            'lateMarksDeduction' => 'decimal:2',
            'grossSal' => 'decimal:2',
            'PFAmt' => 'decimal:2',
            'PTAmt' => 'decimal:2',
            'esic' => 'decimal:2',
            'AdvCuttingAmt' => 'decimal:2',
            'AutoAdvCuttingAmt' => 'decimal:2',
            'otherDeduction' => 'decimal:2',
            'remainingCLAdd' => 'decimal:1',
            'CLDaySal' => 'decimal:2',
            'extraCash' => 'decimal:2',
            'netSal' => 'decimal:2',
            'arrielsDays' => 'decimal:2',
            'finalArrielsDays' => 'decimal:2',
            'arrielPerDaySalAmt' => 'decimal:2',
            'finalArrielAmt' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function salary(): BelongsTo
    {
        return $this->belongsTo(EmpSalary::class, 'empSalMasterID', 'empSalMasterID');
    }

    /**
     * The employee's current posting. Salary reports need the company and
     * centre, which live on emp_work_details rather than the transaction.
     */
    public function workDetail(): HasOne
    {
        return $this->hasOne(EmpWorkDetail::class, 'empID', 'empID')
            ->where('status', EmpWorkDetail::STATUS_ACTIVE)
            ->latestOfMany('empWorkDetailID');
    }

    /**
     * Current bank account, used by the bank salary report and its export.
     */
    public function bankDetail(): HasOne
    {
        return $this->hasOne(EmpBankDetail::class, 'empID', 'empID')
            ->where('status', EmpBankDetail::STATUS_ACTIVE)
            ->latestOfMany('empBankDetailID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

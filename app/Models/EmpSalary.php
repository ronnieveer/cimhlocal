<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class EmpSalary extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'emp_salary_master';

    protected $primaryKey = 'empSalMasterID';

    protected $fillable = [
        'empID',
        'gradeID',
        'basicSalAmt',
        'DA',
        'CONV',
        'PF',
        'PT',
        'ESI',
        'cut25',
        'LWF',
        'totalSalAmt',
        'salaryMode',
        'effectiveFrom',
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
            'PF' => 'integer',
            'PT' => 'integer',
            'ESI' => 'integer',
            'cut25' => 'integer',
            'LWF' => 'integer',
            'salaryMode' => 'integer',
            // Formatted rather than a bare date cast: a plain Carbon serialises as UTC, which
            // turns 2026-11-01 midnight in Asia/Kolkata into 2026-10-31T18:30:00Z and shows
            // the user the previous day - the same trap the employee controllers work around
            // with getRawOriginal() + date10(). Fixing it in the cast covers every consumer.
            'effectiveFrom' => 'date:Y-m-d',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(GradeMaster::class, 'gradeID', 'gradeID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }

    /**
     * The salary master stores no centre of its own - it belongs to an
     * employee, and an employee's centre lives on emp_work_details. Reached
     * through that table rather than duplicated, so a centre filter can never
     * disagree with the employee's actual posting.
     */
    public function center(): HasOneThrough
    {
        return $this->hasOneThrough(
            Center::class,
            EmpWorkDetail::class,
            'empID',
            'centerID',
            'empID',
            'centerID'
        );
    }
}

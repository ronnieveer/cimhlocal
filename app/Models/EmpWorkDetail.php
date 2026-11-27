<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpWorkDetail extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'emp_work_details';

    protected $primaryKey = 'empWorkDetailID';

    protected $fillable = [
        'empID',
        'centerID',
        'companyMasterID',
        'agencyID',
        'gradeID',
        'departmentID',
        'designationID',
        'joiningDate',
        'addCLflag',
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
            'centerID' => 'integer',
            'companyMasterID' => 'integer',
            'agencyID' => 'integer',
            'gradeID' => 'integer',
            'departmentID' => 'integer',
            'designationID' => 'integer',
            'joiningDate' => 'date',
            'addCLflag' => 'integer',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class, 'centerID', 'centerID');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(CompanyMaster::class, 'companyMasterID', 'companyID');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(GradeMaster::class, 'gradeID', 'gradeID');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(DepartmentMaster::class, 'departmentID', 'departmentID');
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(DesignationMaster::class, 'designationID', 'designationID');
    }
}

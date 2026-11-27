<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpContractDetail extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'emp_contract_details';

    protected $primaryKey = 'empContractDetailID';

    protected $fillable = [
        'empID',
        'contractDate',
        'contractType',
        'contractStartDate',
        'contractYear',
        'contractEndDate',
        'incrementDate',
        'isIncrement',
        'contractRenewalDate',
        'probationPeriod',
        'monthYear',
        'remark',
        'addCLflag',
        'allowCL',
        'lastWorkingDate',
        'isContinueContract',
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
            'contractType' => 'integer',
            'contractYear' => 'integer',
            'isIncrement' => 'integer',
            'probationPeriod' => 'integer',
            'monthYear' => 'integer',
            'addCLflag' => 'integer',
            'allowCL' => 'integer',
            'isContinueContract' => 'integer',
            'contractDate' => 'date',
            'contractStartDate' => 'date',
            'contractEndDate' => 'date',
            'incrementDate' => 'date',
            'contractRenewalDate' => 'date',
            'lastWorkingDate' => 'date',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }
}

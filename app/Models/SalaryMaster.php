<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'salary_master';

    protected $primaryKey = 'salaryMasterID';

    protected $fillable = [
        'gradeID',
        'basicSalAmt',
        'DA',
        'CONV',
        'PF',
        'PT',
        'totalSalAmt',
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
            'PF' => 'integer',
            'PT' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(GradeMaster::class, 'gradeID', 'gradeID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

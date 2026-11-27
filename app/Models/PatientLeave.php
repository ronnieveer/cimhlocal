<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientLeave extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_leaves';

    protected $primaryKey = 'patientLeaveID';

    protected $fillable = ['patientID', 'shiftTo', 'fromDate', 'toDate', 'remark', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'];

    protected function casts(): array
    {
        return ['status' => 'integer', 'version' => 'integer', 'fromDate' => 'date', 'toDate' => 'date', 'createdDateTime' => 'datetime', 'modifiedDateTime' => 'datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'patientID', 'patientID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

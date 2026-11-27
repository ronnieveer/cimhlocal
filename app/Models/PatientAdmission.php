<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientAdmission extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_admission';

    protected $primaryKey = 'admissionID';

    protected $fillable = [
        'patientID', 'centerID', 'empID', 'referedBy', 'doctorID', 'referenceCharges',
        'dateForDischarge', 'admissionDate', 'dischargeDate', 'admissionStatus', 'status',
        'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'admissionStatus' => 'integer',
            'version' => 'integer',
            'admissionDate' => 'date',
            'dischargeDate' => 'date',
            'dateForDischarge' => 'date',
            'referenceCharges' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(PatientAdmissionMovement::class, 'admissionID', 'admissionID');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'patientID', 'patientID');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(CenterMaster::class, 'centerID', 'CenterID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

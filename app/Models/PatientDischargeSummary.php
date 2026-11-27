<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientDischargeSummary extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_discharge_summary';

    protected $primaryKey = 'dischargeSummaryID';

    protected $fillable = [
        'admissionID', 'RegNo', 'patientID', 'admdate', 'admTime', 'dischargeSummaryDate', 'dischargeTime',
        'consultant', 'empID', 'patientAge', 'symptoms', 'finalDiagnosis', 'treatmentGiven',
        'responseTowardsTreatment', 'axis1', 'axis2', 'axis3', 'axis4', 'axis5', 'rxGiven',
        'conditionAtTimeOfDcharge', 'adviceOfDcharge', 'investigationReports', 'drReference',
        'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'admdate' => 'date',
            'dischargeSummaryDate' => 'date',
            'admTime' => 'string',
            'dischargeTime' => 'string',
            'patientAge' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'patientID', 'patientID');
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(PatientAdmission::class, 'admissionID', 'admissionID');
    }

    public function consultantDoctor(): BelongsTo
    {
        return $this->belongsTo(DoctorMaster::class, 'consultant', 'doctorID');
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

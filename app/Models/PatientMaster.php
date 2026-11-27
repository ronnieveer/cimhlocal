<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_master';

    protected $primaryKey = 'patientID';

    protected $fillable = [
        'AccountCenterID',
        'registrationNo',
        'srno',
        'hospNo',
        'firstAdmissionDate',
        'titlePrefix',
        'firstName',
        'middleName',
        'surname',
        'patientDOB',
        'patientAge',
        'patientGender',
        'patientMarritalStatus',
        'currentCountry',
        'currentState',
        'currentCity',
        'patientBloodGroup',
        'permanentAddress',
        'currentAddress',
        'permanentPincode',
        'currentPincode',
        'permanentContactType1',
        'permanentContact1',
        'permanentContactType2',
        'permanentContact2',
        'patientEmailID',
        'contactMethod',
        'patientEduQualification',
        'patientOccupation',
        'patientFlag',
        'flagRemarks',
        'status',
        'version',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'AccountCenterID' => 'integer',
            'patientAge' => 'integer',
            'permanentPincode' => 'string',
            'currentPincode' => 'string',
            'permanentContactType1' => 'integer',
            'permanentContactType2' => 'integer',
            'contactMethod' => 'integer',
            'patientEduQualification' => 'integer',
            'patientFlag' => 'integer',
            'status' => 'integer',
            'version' => 'integer',
            'firstAdmissionDate' => 'date',
            'patientDOB' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class, 'AccountCenterID', 'centerID');
    }

    public function familyDetails(): HasMany
    {
        return $this->hasMany(PatientFamilyDetail::class, 'patientID', 'patientID');
    }

    public function psychiatricDetails(): HasMany
    {
        return $this->hasMany(PatientPsychiatricDetail::class, 'psyDataPatientID', 'patientID');
    }

    public function nomineeDetails(): HasMany
    {
        return $this->hasMany(PatientNomineeDetail::class, 'nomineePatientID', 'patientID');
    }
}

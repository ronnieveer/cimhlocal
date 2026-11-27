<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientPsychiatricDetail extends Model
{
    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_psychiatric_details';

    protected $primaryKey = 'psychiatricDetailID';

    protected $fillable = [
        'psyDataPatientID',
        'doctorName',
        'durationOfIllness',
        'monthYear',
        'currentSymptoms',
        'diagnosis',
        'examinedDate',
        'examinedTime',
        'AMPM',
        'psyDataRemarks',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'psyDataPatientID' => 'integer',
            'durationOfIllness' => 'integer',
            'monthYear' => 'integer',
            'AMPM' => 'integer',
            'examinedDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'psyDataPatientID', 'patientID');
    }
}

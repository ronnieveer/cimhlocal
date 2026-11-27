<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientNomineeDetail extends Model
{
    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_nominee_details';

    protected $primaryKey = 'nomineeDetailsID';

    protected $fillable = [
        'nomineePatientID',
        'nomineeName',
        'relationID',
        'nomineeAddress',
        'nomineeMobNo',
        'nomineePriority',
        'status',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'nomineePatientID' => 'integer',
            'relationID' => 'integer',
            'nomineeMobNo' => 'integer',
            'nomineePriority' => 'integer',
            'status' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'nomineePatientID', 'patientID');
    }
}

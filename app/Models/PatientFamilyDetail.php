<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientFamilyDetail extends Model
{
    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_family_details';

    protected $primaryKey = 'patientFamilyDetailID';

    protected $fillable = [
        'patientID',
        'titlePrefix1',
        'personName',
        'contactNo',
        'contactNo1',
        'contactPriority',
        'famRelationID',
        'famAddress',
        'famCity',
        'famPincode',
        'famState',
        'famCountry',
        'famMobileNo',
        'famPhoneResi',
        'famPhoneOffice',
        'famEmailID',
        'famFirstName',
        'famFatherName',
        'famSurname',
        'famContactType1',
        'famContactNo1',
        'famContactType2',
        'famContactNo2',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'patientID' => 'integer',
            'contactPriority' => 'integer',
            'famRelationID' => 'integer',
            'famPincode' => 'integer',
            'famContactType1' => 'integer',
            'famContactNo1' => 'integer',
            'famContactType2' => 'integer',
            'famContactNo2' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'patientID', 'patientID');
    }

    public function relation(): BelongsTo
    {
        return $this->belongsTo(RelationMaster::class, 'famRelationID', 'relationID');
    }
}

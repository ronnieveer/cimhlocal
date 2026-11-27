<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpContactDetail extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'emp_contact_details';

    protected $primaryKey = 'empContactDetailID';

    protected $fillable = [
        'empID',
        'mobNo1',
        'mobNo2',
        'residenceNo1',
        'emailID1',
        'countryID',
        'stateID',
        'city',
        'currentAddress',
        'permanentAddress',
        'currentPincode',
        'permanentPincode',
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
            'mobNo1' => 'integer',
            'mobNo2' => 'integer',
            'residenceNo1' => 'integer',
            'countryID' => 'integer',
            'currentPincode' => 'integer',
            'permanentPincode' => 'integer',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function state(): BelongsTo
    {
        return $this->belongsTo(StateMaster::class, 'stateID', 'stateID');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(CountryMaster::class, 'countryID', 'countryID');
    }
}

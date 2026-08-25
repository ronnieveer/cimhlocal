<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Center extends Model
{
    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'center_master';

    protected $primaryKey = 'centerID';

    protected $fillable = [
        'centerName',
        'locationID',
        'companyMasterID',
        'maxCapacity',
        'centerAddr',
        'centerPincode',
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
            'maxCapacity' => 'integer',
            'centerPincode' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }
}

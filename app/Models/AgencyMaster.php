<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'agency_master';

    protected $primaryKey = 'agencyID';

    protected $fillable = [
        'agencyName',
        'agencyAddress',
        'city',
        'pincode',
        'contactPersonName',
        'contactPersonDesignation',
        'contactPersonPhone1',
        'contactPersonPhone2',
        'contactPersonEmail',
        'bankName',
        'branchname',
        'accno',
        'ifsccode',
        'panno',
        'adharno',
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
            'status' => 'integer',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

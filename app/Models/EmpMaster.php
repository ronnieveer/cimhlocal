<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class EmpMaster extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'emp_master';

    protected $primaryKey = 'empID';

    protected $fillable = [
        'empCode',
        'empFirstName',
        'empLastName',
        'empFatherName',
        'empMotherName',
        'gender',
        'marritalStatus',
        'dateOfBirth',
        'dateOfMarriage',
        'spouseName',
        'bloodGroup',
        'adharNo',
        'panNo',
        'qualification',
        'drivingLicenseNo',
        'residentType',
        'agencyemp',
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
            'agencyemp' => 'integer',
            // The column is a 1-character string but the API contract is
            // numeric (1 = Male, 2 = Female), so it is cast here to keep the
            // JSON payload numeric - a string value never matches the numeric
            // dropdown options on the client.
            'gender' => 'integer',
            'marritalStatus' => 'integer',
            'residentType' => 'integer',
            'dateOfBirth' => 'date',
            'dateOfMarriage' => 'date',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function contactDetails(): HasMany
    {
        return $this->hasMany(EmpContactDetail::class, 'empID', 'empID');
    }

    public function bankDetails(): HasMany
    {
        return $this->hasMany(EmpBankDetail::class, 'empID', 'empID');
    }

    public function contractDetails(): HasMany
    {
        return $this->hasMany(EmpContractDetail::class, 'empID', 'empID');
    }

    public function workDetails(): HasMany
    {
        return $this->hasMany(EmpWorkDetail::class, 'empID', 'empID');
    }

    public function activeWorkDetail(): HasOne
    {
        return $this->hasOne(EmpWorkDetail::class, 'empID', 'empID')
            ->where('status', self::STATUS_ACTIVE)
            ->latest('empWorkDetailID');
    }

    public function pfDetails(): HasMany
    {
        return $this->hasMany(EmpPfdDetail::class, 'empID', 'empID');
    }

    public function salary(): HasMany
    {
        return $this->hasMany(EmpSalary::class, 'empID', 'empID');
    }

    public function docDetails(): HasMany
    {
        return $this->hasMany(EmpDocDetail::class, 'empID', 'empID');
    }

    public function docFiles(): HasMany
    {
        return $this->hasMany(EmpDocFile::class, 'empID', 'empID');
    }

    public function educationDetails(): HasMany
    {
        return $this->hasMany(EmpEducationDetail::class, 'empID', 'empID');
    }

    public function familyDetails(): HasMany
    {
        return $this->hasMany(EmpFamilyDetail::class, 'empID', 'empID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'company_master';

    protected $primaryKey = 'companyID';

    protected $fillable = [
        'companyFullName',
        'companyShortName',
        'companyAddress',
        'city',
        'companyPhone1',
        'companyPhone2',
        'companyEmail1',
        'companyEmail2',
        'comRegNo',
        'coacname',
        'coacno',
        'cobank',
        'cobranch',
        'coifsc',
        'codirector',
        'codesig',
        'note',
        'image',
        'qrbank',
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

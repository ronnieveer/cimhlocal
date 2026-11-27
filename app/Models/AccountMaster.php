<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountMaster extends Model
{
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const MASTER_GROUP_EMPLOYEE = 'E';

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'account_master';

    protected $primaryKey = 'accountMasterID';

    protected $fillable = [
        'AccountCenterID',
        'masterID',
        'masterGrp',
        'status',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            // Historical rows carry MySQL's zero datetime, which Carbon cannot
            // parse, so the audit columns stay as stored strings here.
            'AccountCenterID' => 'integer',
            'masterID' => 'integer',
            'status' => 'integer',
            'createdUser' => 'integer',
            'modifiedUser' => 'integer',
        ];
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(Center::class, 'AccountCenterID', 'centerID');
    }
}

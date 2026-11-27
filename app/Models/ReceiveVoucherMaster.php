<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class ReceiveVoucherMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'receive_voucher_master';

    protected $primaryKey = 'receiveID';

    protected $fillable = [
        'receiveDate',
        'payrecVoucherTypeID',
        'isVehicleVoucher',
        'vehicleNo',
        'accountGroup',
        'accountID',
        'cashBankFlag',
        'billNo',
        'amount',
        'narration',
        'bankID',
        'chequeNo',
        'chequeDate',
        'accountCenterID',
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
            'amount' => 'decimal:2',
            'receiveDate' => 'date',
            'chequeDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }
}

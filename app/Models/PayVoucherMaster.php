<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class PayVoucherMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'pay_voucher_master';

    protected $primaryKey = 'payID';

    protected $fillable = [
        'accountCenterID',
        'voucherNo',
        'voucherDate',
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
        'isRTGS',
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
            'voucherDate' => 'date',
            'chequeDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }
}

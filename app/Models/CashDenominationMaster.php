<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashDenominationMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'cash_denomination_master';

    protected $primaryKey = 'cashDenominationID';

    protected $fillable = [
        'denominationType', 'denominationDate', 'openingBal', 'closingBal',
        'qty2000', 'qty1000', 'qty500', 'qty200', 'qty100', 'qty50', 'qty20', 'qty10', 'qty5',
        'amt2000', 'amt1000', 'amt500', 'amt200', 'amt100', 'amt50', 'amt20', 'amt10', 'amt5', 'amtCoins',
        'totalAmount', 'cashInHand', 'amountReceived', 'accountCenterID', 'status',
        'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'denominationType' => 'integer',
            'denominationDate' => 'date',
            'openingBal' => 'decimal:2',
            'closingBal' => 'decimal:2',
            'amt2000' => 'decimal:2',
            'amt1000' => 'decimal:2',
            'amt500' => 'decimal:2',
            'amt200' => 'decimal:2',
            'amt100' => 'decimal:2',
            'amt50' => 'decimal:2',
            'amt20' => 'decimal:2',
            'amt10' => 'decimal:2',
            'amt5' => 'decimal:2',
            'amtCoins' => 'decimal:2',
            'totalAmount' => 'decimal:2',
            'cashInHand' => 'decimal:2',
            'amountReceived' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

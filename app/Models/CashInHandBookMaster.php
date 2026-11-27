<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashInHandBookMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'cash_in_hand_book_master';

    protected $primaryKey = 'transactionID';

    protected $fillable = [
        'voucherID', 'accesscenterID', 'transactionDate', 'payreceiveflag', 'voucherParticularID',
        'accountID', 'centerID', 'narration', 'amount', 'status',
        'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'transactionDate' => 'date',
            'payreceiveflag' => 'integer',
            'amount' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function particular(): BelongsTo
    {
        return $this->belongsTo(VoucherParticularMaster::class, 'voucherParticularID', 'voucherParticularID');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(CenterMaster::class, 'centerID', 'CenterID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

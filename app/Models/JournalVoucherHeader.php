<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JournalVoucherHeader extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'journal_voucher_header';

    protected $primaryKey = 'jvID';

    protected $fillable = ['jvNo', 'jvDate', 'jvTypeID', 'outstandingAmt', 'jvAmount', 'remark', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'];

    protected function casts(): array
    {
        return ['status' => 'integer', 'version' => 'integer', 'jvDate' => 'date', 'outstandingAmt' => 'decimal:2', 'jvAmount' => 'decimal:2', 'createdDateTime' => 'datetime', 'modifiedDateTime' => 'datetime'];
    }

    public function details(): HasMany
    {
        return $this->hasMany(JournalVoucherDetail::class, 'jvID', 'jvID');
    }

    public function jvType(): BelongsTo
    {
        return $this->belongsTo(JvTypeMaster::class, 'jvTypeID', 'jvTypeID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

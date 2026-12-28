<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdvSchedulingMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'adv_scheduling_master';

    protected $primaryKey = 'advSchedulingMasterID';

    protected $appends = ['returnedAdvance', 'pendingAdvance'];

    protected $fillable = [
        'empID', 'advAmtTaken', 'advAmtTakenDate', 'returnAmtPerMonth', 'fromDate', 'toDate',
        'revisedDate', 'remark', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'advAmtTaken' => 'decimal:2',
            'returnAmtPerMonth' => 'decimal:2',
            'advAmtTakenDate' => 'date',
            'fromDate' => 'date',
            'toDate' => 'date',
            'revisedDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    /**
     * Active salary deductions and return vouchers are both applied against an
     * advance. Sums are eager loaded so the list never performs per-row queries.
     */
    public function scopeWithAdvanceTotals(Builder $query): Builder
    {
        return $query
            ->withSum(['details as returned_amount' => fn (Builder $q) => $q->where('status', self::STATUS_ACTIVE)], 'returningAmt')
            ->withSum(['returnVouchers as voucher_amount' => fn (Builder $q) => $q->where('status', EmpAdvReturnVoucher::STATUS_ACTIVE)], 'voucherAmount');
    }

    public function getReturnedAdvanceAttribute(): float
    {
        return round((float) ($this->returned_amount ?? 0) + (float) ($this->voucher_amount ?? 0), 2);
    }

    public function getPendingAdvanceAttribute(): float
    {
        return round(max(0, (float) $this->advAmtTaken - $this->returnedAdvance), 2);
    }

    public function details(): HasMany
    {
        return $this->hasMany(AdvSchedulingDetail::class, 'advSchedulingMasterID', 'advSchedulingMasterID');
    }

    public function returnVouchers(): HasMany
    {
        return $this->hasMany(EmpAdvReturnVoucher::class, 'empID', 'empID');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

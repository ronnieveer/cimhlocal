<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JournalVoucherDetail extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'journal_voucher_detail';

    protected $primaryKey = 'jvDetailID';

    protected $fillable = ['jvID', 'patientID', 'receiptTypeID', 'drcrnote', 'amount', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'];

    protected function casts(): array
    {
        return ['status' => 'integer', 'version' => 'integer', 'drcrnote' => 'integer', 'amount' => 'decimal:2', 'createdDateTime' => 'datetime', 'modifiedDateTime' => 'datetime'];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(JournalVoucherHeader::class, 'jvID', 'jvID');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'patientID', 'patientID');
    }

    public function receiptType(): BelongsTo
    {
        return $this->belongsTo(PatientReceiptAmountBifurcationTypeMaster::class, 'receiptTypeID', 'receiptTypeID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

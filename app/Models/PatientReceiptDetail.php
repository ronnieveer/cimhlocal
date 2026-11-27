<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientReceiptDetail extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_receipt_detail';

    protected $primaryKey = 'receiptDetailID';

    protected $fillable = ['receiptID', 'receiptType', 'amount', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'amount' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(PatientReceiptHeader::class, 'receiptID', 'receiptID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

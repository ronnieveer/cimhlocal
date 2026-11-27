<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientReceiptHeader extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_receipt_header';

    protected $primaryKey = 'receiptID';

    protected $fillable = [
        'accountCenterID', 'receiptSeq', 'receiptNoOld', 'receiptNo', 'receiptDate',
        'patientID', 'patientFamName', 'centerID', 'billTypeFlag', 'paymentTypeID',
        'referenceNo', 'referenceDate', 'bankName', 'branchName', 'totalAmount',
        'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'receiptDate' => 'date',
            'referenceDate' => 'date',
            'totalAmount' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(PatientReceiptDetail::class, 'receiptID', 'receiptID');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'patientID', 'patientID');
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

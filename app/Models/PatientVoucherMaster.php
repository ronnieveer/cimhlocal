<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PatientVoucherMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_voucher_master';

    protected $primaryKey = 'voucherMasterID';

    protected $fillable = [
        'accountCenterID', 'patientVoucherNo', 'singleMultiVoucherFlag', 'accountMasterID',
        'centerID', 'voucherTypeID', 'voucherDate', 'voucherTime', 'patientID',
        'payReceiveFlag', 'payReceiveAmt', 'TotalAmount', 'status',
        'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'singleMultiVoucherFlag' => 'integer',
            'voucherDate' => 'date',
            'TotalAmount' => 'decimal:2',
            'payReceiveAmt' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(PatientVoucherDetail::class, 'voucherMasterID', 'voucherMasterID');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(CenterMaster::class, 'centerID', 'CenterID');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(PatientMaster::class, 'patientID', 'patientID');
    }

    public function voucherType(): BelongsTo
    {
        return $this->belongsTo(VoucherTypeMaster::class, 'voucherTypeID', 'voucherTypeID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

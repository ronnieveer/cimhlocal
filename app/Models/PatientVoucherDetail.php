<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientVoucherDetail extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_voucher_detail';

    protected $primaryKey = 'voucherDetailID';

    protected $fillable = [
        'voucherMasterID', 'voucherParticularID', 'voucherNarration', 'voucherAmount',
        'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'voucherAmount' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(PatientVoucherMaster::class, 'voucherMasterID', 'voucherMasterID');
    }

    public function particular(): BelongsTo
    {
        return $this->belongsTo(VoucherParticularMaster::class, 'voucherParticularID', 'voucherParticularID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

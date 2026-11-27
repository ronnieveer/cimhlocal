<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAdmissionMovement extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'patient_admission_movement';

    protected $primaryKey = 'movementID';

    protected $fillable = [
        'admissionID', 'centerID', 'wardID', 'accomodationTypeID', 'admissionMoveDate',
        'monthlyFees', 'refundableDeposit', 'nursingCharges', 'admissionFees',
        'discMonthlyFees', 'discRefundableDeposit', 'discNursingCharges', 'totalDiscount',
        'totalFees', 'remarks', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'admissionMoveDate' => 'date',
            'monthlyFees' => 'decimal:2',
            'refundableDeposit' => 'decimal:2',
            'nursingCharges' => 'decimal:2',
            'admissionFees' => 'decimal:2',
            'discMonthlyFees' => 'decimal:2',
            'discRefundableDeposit' => 'decimal:2',
            'discNursingCharges' => 'decimal:2',
            'totalDiscount' => 'decimal:2',
            'totalFees' => 'decimal:2',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(PatientAdmission::class, 'admissionID', 'admissionID');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(CenterMaster::class, 'centerID', 'CenterID');
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(WardMaster::class, 'wardID', 'wardID');
    }

    public function accomodationType(): BelongsTo
    {
        return $this->belongsTo(PatientAccomodationTypeMaster::class, 'accomodationTypeID', 'accomodationTypeID');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

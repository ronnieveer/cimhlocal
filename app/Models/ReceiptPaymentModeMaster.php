<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class ReceiptPaymentModeMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'receipt_payment_mode_master';

    protected $primaryKey = 'paymentModeID';

    protected $fillable = ['paymentModeName', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'];

    protected function casts(): array
    {
        return ['status' => 'integer', 'version' => 'integer', 'createdDateTime' => 'datetime', 'modifiedDateTime' => 'datetime'];
    }
}

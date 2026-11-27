<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

class JvTypeMaster extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'jvtype_master';

    protected $primaryKey = 'jvTypeID';

    protected $fillable = ['jvTypeName', 'status', 'createdUser', 'createdDateTime', 'modifiedUser', 'modifiedDateTime'];

    protected function casts(): array
    {
        return ['status' => 'integer', 'version' => 'integer', 'createdDateTime' => 'datetime', 'modifiedDateTime' => 'datetime'];
    }
}

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationSetting extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'application_settings';

    protected $primaryKey = 'settingID';

    protected $fillable = [
        'empInitialCode',
        'backupFolderPath',
        'wrapTableText',
        'empNameDetail',
        'status',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'version' => 'integer',
            'wrapTableText' => 'boolean',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

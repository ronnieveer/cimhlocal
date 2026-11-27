<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationMaster extends Model
{
    use Auditable;

    // Soft-delete lifecycle: rows are never removed, only re-flagged
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'location_master';

    protected $primaryKey = 'locationID';

    protected $fillable = [
        'locationName',
        'stateID',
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
            // Optimistic-concurrency token - server-controlled, never
            // writable from the client (intentionally not in fillable).
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    /**
     * Parent state of the location (nullable FK -> state_master).
     */
    public function state(): BelongsTo
    {
        return $this->belongsTo(StateMaster::class, 'stateID', 'stateID');
    }

    /**
     * User who last updated the record (left-join equivalent: nullable FK).
     */
    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

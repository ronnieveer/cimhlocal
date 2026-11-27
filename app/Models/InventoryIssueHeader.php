<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryIssueHeader extends Model
{
    use Auditable;

    public const STATUS_DELETED = 0;

    public const STATUS_COMPLETE = 1;

    public const STATUS_DRAFT = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'inv_issuetocenter_header';

    protected $primaryKey = 'invIssueID';

    protected $fillable = [
        'issueDate',
        'invRequestID',
        'centerID',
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
            'issueDate' => 'date',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(InventoryIssueDetail::class, 'invIssueID', 'invIssueID');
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

<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemMaster extends Model
{
    use Auditable;

    // Soft-delete lifecycle: rows are never removed, only re-flagged
    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'item_master';

    protected $primaryKey = 'itemID';

    protected $fillable = [
        'itemCategoryID',
        'itemName',
        'quantity',
        'rate',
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
            'quantity' => 'integer',
            'rate' => 'decimal:2',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    /**
     * Parent item category of the item (nullable FK -> itemcategory_master).
     */
    public function itemCategory(): BelongsTo
    {
        return $this->belongsTo(ItemCategoryMaster::class, 'itemCategoryID', 'itemCategoryID');
    }

    /**
     * User who last updated the record (left-join equivalent: nullable FK).
     */
    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }
}

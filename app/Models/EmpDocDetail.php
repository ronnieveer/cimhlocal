<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmpDocDetail extends Model
{
    use Auditable;
    use HasFactory;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'emp_doc_details';

    protected $primaryKey = 'empDocDetailsID';

    protected $fillable = [
        'empID',
        'docTypeID',
        'docName',
        'docKey',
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
            'docTypeID' => 'integer',
            'version' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmpMaster::class, 'empID', 'empID');
    }

    public function docType(): BelongsTo
    {
        return $this->belongsTo(DocTypeMaster::class, 'docTypeID', 'docTypeID');
    }

    // Joined on docKey rather than empDocDetailsID: syncMany() recreates this row
    // on every employee save, so its primary key does not survive, while docKey
    // does and the files stay attached to the same document.
    public function files(): HasMany
    {
        return $this->hasMany(EmpDocFile::class, 'docKey', 'docKey');
    }
}

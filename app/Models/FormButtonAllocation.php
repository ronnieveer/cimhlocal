<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormButtonAllocation extends Model
{
    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'form_button_allocation';

    protected $primaryKey = 'formButtonAllocationID';

    protected $fillable = [
        'formID',
        'formButtonID',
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
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'formID', 'formID');
    }

    public function button(): BelongsTo
    {
        return $this->belongsTo(FormButton::class, 'formButtonID', 'formButtonID');
    }
}

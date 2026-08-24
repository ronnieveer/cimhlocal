<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormButton extends Model
{
    public const CREATED_AT = 'createdDateTime';
    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'form_button_master';
    protected $primaryKey = 'formButtonID';

    protected $fillable = [
        'formButtonName',
        'buttonIDName',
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
}
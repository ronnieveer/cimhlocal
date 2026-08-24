<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    public const CREATED_AT = 'createdDateTime';
    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'menu_master';
    protected $primaryKey = 'menuID';
    public $incrementing = true;

    protected $fillable = [
        'menuName',
        'parentMenuID',
        'iconClass',
        'hrefAction',
        'indexNo',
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
            'indexNo' => 'integer',
            'parentMenuID' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'parentMenuID', 'menuID');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Menu::class, 'parentMenuID', 'menuID');
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class, 'menuID', 'menuID');
    }
}
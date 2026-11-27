<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportLayout extends Model
{
    protected $table = 'report_layouts';

    protected $primaryKey = 'layoutID';

    public const STATUS_ACTIVE = 1;

    public const STATUS_INACTIVE = 0;

    protected $guarded = [];

    protected $casts = [
        'columns' => 'array',
        'allowedFormats' => 'array',
        'showTotals' => 'boolean',
    ];

    public $timestamps = false;
}

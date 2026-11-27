<?php

namespace App\Services;

use App\Models\ReportLayout;

class ReportLayoutService
{
    public const DEFAULT_REPORT_CODE = 'salary-extra-work';

    /** @var array<int, string> */
    public const DEFAULT_COLUMNS = ['id', 'employee', 'code', 'center', 'month', 'year', 'gross', 'days', 'amount'];

    /** @var array<int, string> */
    public const DEFAULT_FORMATS = ['pdf', 'xlsx', 'docx'];

    public function current(string $reportCode = self::DEFAULT_REPORT_CODE): ReportLayout
    {
        $layout = ReportLayout::query()->where('reportCode', $reportCode)->where('status', ReportLayout::STATUS_ACTIVE)->orderBy('layoutID')->first();

        if ($layout !== null) {
            return $layout;
        }

        return ReportLayout::query()->create([
            'reportCode' => $reportCode,
            'layoutTitle' => 'Salary Transfer Report',
            'title' => 'Salary Transfer Report',
            'companyName' => null,
            'bankName' => null,
            'branchName' => null,
            'columns' => self::DEFAULT_COLUMNS,
            'allowedFormats' => self::DEFAULT_FORMATS,
            'showTotals' => true,
            'version' => 1,
            'status' => ReportLayout::STATUS_ACTIVE,
            'createdUser' => null,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => now(),
        ])->refresh();
    }

    /** @return array<int, string> */
    public function columns(ReportLayout $layout): array
    {
        $columns = is_array($layout->columns) ? $layout->columns : self::DEFAULT_COLUMNS;

        return $columns === [] ? self::DEFAULT_COLUMNS : array_values($columns);
    }

    /** @return array<int, string> */
    public function formats(ReportLayout $layout): array
    {
        $formats = is_array($layout->allowedFormats) ? $layout->allowedFormats : self::DEFAULT_FORMATS;

        return $formats === [] ? self::DEFAULT_FORMATS : array_values($formats);
    }
}

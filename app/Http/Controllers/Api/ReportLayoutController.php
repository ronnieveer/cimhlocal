<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\OptimisticRecordUpdater;
use App\Services\ReportLayoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportLayoutController extends Controller
{
    private const COLUMNS = ['id', 'employee', 'code', 'center', 'month', 'year', 'gross', 'days', 'amount'];

    public function __construct(private readonly ReportLayoutService $layouts) {}

    public function show(Request $request): JsonResponse
    {
        $layout = $this->layouts->current();

        return response()->json(['layout' => $layout, 'columns' => self::COLUMNS, 'formats' => ReportLayoutService::DEFAULT_FORMATS]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'layoutTitle' => ['nullable', 'string', 'max:150'],
            'title' => ['nullable', 'string', 'max:150'],
            'headerText' => ['nullable', 'string'],
            'footerText' => ['nullable', 'string'],
            'companyName' => ['nullable', 'string', 'max:150'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchName' => ['nullable', 'string', 'max:100'],
            'showTotals' => ['nullable', 'boolean'],
            'columns' => ['nullable', 'array'],
            'columns.*' => ['string', 'in:'.implode(',', self::COLUMNS)],
            'allowedFormats' => ['nullable', 'array'],
            'allowedFormats.*' => ['string', 'in:pdf,xlsx,docx'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $record = $this->layouts->current();

        $columns = array_values(array_unique($data['columns'] ?? $this->layouts->columns($record)));
        $formats = array_values(array_unique($data['allowedFormats'] ?? $this->layouts->formats($record)));

        $result = app(OptimisticRecordUpdater::class)->update(
            $record,
            [
                'layoutTitle' => $data['layoutTitle'] ?? $record->layoutTitle,
                'title' => $data['title'] ?? $record->title,
                'headerText' => array_key_exists('headerText', $data) ? ($data['headerText'] ?: null) : $record->headerText,
                'footerText' => array_key_exists('footerText', $data) ? ($data['footerText'] ?: null) : $record->footerText,
                'companyName' => array_key_exists('companyName', $data) ? ($data['companyName'] ?: null) : $record->companyName,
                'bankName' => array_key_exists('bankName', $data) ? ($data['bankName'] ?: null) : $record->bankName,
                'branchName' => array_key_exists('branchName', $data) ? ($data['branchName'] ?: null) : $record->branchName,
                'showTotals' => array_key_exists('showTotals', $data) ? (bool) $data['showTotals'] : $record->showTotals,
                'columns' => $columns,
                'allowedFormats' => $formats,
            ],
            ['title', 'headerText', 'footerText', 'companyName', 'bankName', 'branchName', 'showTotals', 'columns', 'allowedFormats', 'layoutTitle'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'Layout was modified by another user. Latest values reloaded.',
                'layout' => $this->layouts->current(),
            ], 409);
        }

        ActivityLogger::record('UPDATE', 'REPORT_LAYOUT', $request->user()->id, 'report_layout', $result['record']->layoutID, 'Report layout updated');

        return response()->json(['layout' => $result['record'], 'changed' => $result['changed'] ?? true]);
    }
}

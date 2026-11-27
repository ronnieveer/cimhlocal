<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MonthwiseHolidayMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonthwiseHolidayMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = MonthwiseHolidayMaster::query()
            ->where('status', '!=', MonthwiseHolidayMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'holidayID',
            'sortColumns' => [
                'holidayID' => 'holidayID',
                'occationName' => 'occationName',
                'date' => 'date',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['holidayID', 'desc'],
            'select' => [
                'holidayID',
                'occationName',
                'date',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['occationName', 'remark'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'holidayID' => ['type' => 'text', 'column' => 'holidayID'],
                'occationName' => ['type' => 'text', 'column' => 'occationName'],
                'dateFrom' => ['type' => 'dateFrom', 'column' => 'date'],
                'dateTo' => ['type' => 'dateTo', 'column' => 'date'],
                'remark' => ['type' => 'text', 'column' => 'remark'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(MonthwiseHolidayMaster $holiday): JsonResponse
    {
        return response()->json(['holiday' => $holiday]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'occationName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/'],
            'date' => ['required', 'date'],
            'remark' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $holiday = MonthwiseHolidayMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'MONTHWISE_HOLIDAY_MASTER', $request->user()->id, 'holiday', $holiday->holidayID, 'Holiday created: '.$holiday->occationName);

        $holiday->refresh();

        return response()->json(['holiday' => $holiday], 201);
    }

    public function update(Request $request, MonthwiseHolidayMaster $holiday): JsonResponse
    {
        $data = $request->validate([
            'occationName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/'],
            'date' => ['required', 'date'],
            'remark' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $holiday,
            [
                'occationName' => $data['occationName'],
                'date' => $data['date'],
                'remark' => $data['remark'] ?? $holiday->remark,
                'status' => $data['status'] ?? $holiday->status,
            ],
            ['occationName', 'date', 'remark', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'holiday' => $holiday->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'holiday' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'MONTHWISE_HOLIDAY_MASTER',
            $request->user()->id,
            'holiday',
            $holiday->holidayID,
            'Holiday updated: '.$holiday->occationName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['holiday' => $result['record']]);
    }

    public function destroy(Request $request, MonthwiseHolidayMaster $holiday): JsonResponse
    {
        ActivityLogger::record('DELETE', 'MONTHWISE_HOLIDAY_MASTER', $request->user()->id, 'holiday', $holiday->holidayID, 'Holiday soft-deleted: '.$holiday->occationName);

        $holiday->update([
            'status' => MonthwiseHolidayMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Holiday deleted.']);
    }
}

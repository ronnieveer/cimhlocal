<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdvSchedulingDetail;
use App\Models\AdvSchedulingMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdvSchedulingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = AdvSchedulingMaster::query()
            ->where('status', '!=', AdvSchedulingMaster::STATUS_DELETED)
            ->with(['employee' => fn ($q) => $q->select('empID', 'empFirstName', 'empLastName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details')
            ->withSum('details', 'returningAmt');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'advSchedulingMasterID',
            'sortColumns' => [
                'advSchedulingMasterID' => 'advSchedulingMasterID',
                'empID' => 'empID',
                'advAmtTaken' => 'advAmtTaken',
                'fromDate' => 'fromDate',
                'returnAmtPerMonth' => 'returnAmtPerMonth',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['advSchedulingMasterID', 'desc'],
            'select' => [
                'advSchedulingMasterID',
                'empID',
                'advAmtTaken',
                'advAmtTakenDate',
                'returnAmtPerMonth',
                'fromDate',
                'toDate',
                'revisedDate',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['remark'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'advSchedulingMasterID' => ['type' => 'text', 'column' => 'advSchedulingMasterID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(AdvSchedulingMaster $schedule): JsonResponse
    {
        $schedule->load(['details', 'employee', 'modifiedBy']);

        return response()->json(['schedule' => $schedule]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'advAmtTaken' => ['required', 'numeric', 'min:0'],
            'advAmtTakenDate' => ['required', 'date'],
            'returnAmtPerMonth' => ['required', 'numeric', 'min:0'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['nullable', 'date'],
            'revisedDate' => ['nullable', 'date'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $schedule = AdvSchedulingMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'ADV_SCHEDULING', $request->user()->id, 'advScheduling', $schedule->advSchedulingMasterID, 'Advance scheduling created.');

        $schedule->refresh();
        $schedule->load(['details', 'employee', 'modifiedBy']);

        return response()->json(['schedule' => $schedule], 201);
    }

    public function update(Request $request, AdvSchedulingMaster $schedule): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'advAmtTaken' => ['required', 'numeric', 'min:0'],
            'advAmtTakenDate' => ['required', 'date'],
            'returnAmtPerMonth' => ['required', 'numeric', 'min:0'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['nullable', 'date'],
            'revisedDate' => ['nullable', 'date'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $schedule->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'ADV_SCHEDULING', $request->user()->id, 'advScheduling', $schedule->advSchedulingMasterID, 'Advance scheduling updated.');

        return response()->json(['schedule' => $schedule->fresh(['details', 'employee', 'modifiedBy'])]);
    }

    public function destroy(AdvSchedulingMaster $schedule): JsonResponse
    {
        ActivityLogger::record('DELETE', 'ADV_SCHEDULING', request()->user()->id, 'advScheduling', $schedule->advSchedulingMasterID, 'Advance scheduling soft-deleted.');

        $schedule->update([
            'status' => AdvSchedulingMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        AdvSchedulingDetail::where('advSchedulingMasterID', $schedule->advSchedulingMasterID)->update([
            'status' => AdvSchedulingDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Advance scheduling deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DctReferenceList;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DctReferenceListController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = DctReferenceList::query()
            ->where('status', '!=', DctReferenceList::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'doctor' => fn ($q) => $q->select('doctorID', 'doctorName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'dctReferenceListID',
            'sortColumns' => [
                'dctReferenceListID' => 'dctReferenceListID',
                'doctorID' => 'doctorID',
                'srno' => 'srno',
                'amount' => 'amount',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['dctReferenceListID', 'desc'],
            'select' => [
                'dctReferenceListID',
                'doctorID',
                'srno',
                'amount',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['srno'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'dctReferenceListID' => ['type' => 'text', 'column' => 'dctReferenceListID'],
                'doctorID' => ['type' => 'exact', 'column' => 'doctorID'],
                'srno' => ['type' => 'text', 'column' => 'srno'],
                'amount' => ['type' => 'number', 'column' => 'amount'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(DctReferenceList $dctreference): JsonResponse
    {
        return response()->json(['dctreference' => $dctreference]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'doctorID' => ['required', 'integer', 'exists:doctor_master,doctorID'],
            'srno' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $dctreference = DctReferenceList::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'DCT_REFERENCE_LIST', $request->user()->id, 'dctreference', $dctreference->dctReferenceListID, 'DCT Reference created: '.$dctreference->srno);

        $dctreference->refresh();

        return response()->json(['dctreference' => $dctreference], 201);
    }

    public function update(Request $request, DctReferenceList $dctreference): JsonResponse
    {
        $data = $request->validate([
            'doctorID' => ['required', 'integer', 'exists:doctor_master,doctorID'],
            'srno' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $dctreference,
            [
                'doctorID' => $data['doctorID'],
                'srno' => $data['srno'],
                'amount' => $data['amount'],
                'status' => $data['status'] ?? $dctreference->status,
            ],
            ['doctorID', 'srno', 'amount', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'dctreference' => $dctreference->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'dctreference' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'DCT_REFERENCE_LIST',
            $request->user()->id,
            'dctreference',
            $dctreference->dctReferenceListID,
            'DCT Reference updated: '.$dctreference->srno,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['dctreference' => $result['record']]);
    }

    public function destroy(Request $request, DctReferenceList $dctreference): JsonResponse
    {
        ActivityLogger::record('DELETE', 'DCT_REFERENCE_LIST', $request->user()->id, 'dctreference', $dctreference->dctReferenceListID, 'DCT Reference soft-deleted: '.$dctreference->srno);

        $dctreference->update([
            'status' => DctReferenceList::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'DCT Reference deleted.']);
    }
}

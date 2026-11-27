<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CenterMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = Center::query()
            ->where('status', '!=', Center::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'location' => fn ($q) => $q->select('locationID', 'locationName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'centerID',
            'sortColumns' => [
                'centerID' => 'centerID',
                'centerName' => 'centerName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['centerID', 'desc'],
            'select' => [
                'centerID',
                'centerName',
                'locationID',
                'companyMasterID',
                'maxCapacity',
                'centerAddr',
                'centerPincode',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['centerName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'centerID' => ['type' => 'text', 'column' => 'centerID'],
                'centerName' => ['type' => 'text', 'column' => 'centerName'],
                'maxCapacity' => ['type' => 'number', 'column' => 'maxCapacity'],
                'centerAddr' => ['type' => 'text', 'column' => 'centerAddr'],
                'centerPincode' => ['type' => 'number', 'column' => 'centerPincode'],
                'locationID' => ['type' => 'exact', 'column' => 'locationID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(Center $center): JsonResponse
    {
        return response()->json(['center' => $center->load('location')]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'centerName' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z ]+$/', 'unique:center_master,centerName'],
            'locationID' => ['nullable', 'integer', 'exists:location_master,locationID'],
            'maxCapacity' => ['nullable', 'integer', 'between:0,9999'],
            'centerAddr' => ['nullable', 'string', 'max:1000'],
            'centerPincode' => ['nullable', 'integer', 'between:100000,999999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $center = Center::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'CENTER_MASTER', $request->user()->id, 'center', $center->centerID, 'Center created: '.$center->centerName);

        $center->refresh();

        return response()->json(['center' => $center->load('location')], 201);
    }

    public function update(Request $request, Center $center): JsonResponse
    {
        $data = $request->validate([
            'centerName' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z ]+$/', 'unique:center_master,centerName,'.$center->centerID.',centerID'],
            'locationID' => ['nullable', 'integer', 'exists:location_master,locationID'],
            'maxCapacity' => ['nullable', 'integer', 'between:0,9999'],
            'centerAddr' => ['nullable', 'string', 'max:1000'],
            'centerPincode' => ['nullable', 'integer', 'between:100000,999999'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $center,
            [
                'centerName' => $data['centerName'],
                'locationID' => $data['locationID'] ?? $center->locationID,
                'maxCapacity' => $data['maxCapacity'] ?? $center->maxCapacity,
                'centerAddr' => $data['centerAddr'] ?? $center->centerAddr,
                'centerPincode' => $data['centerPincode'] ?? $center->centerPincode,
                'status' => $data['status'] ?? $center->status,
            ],
            ['centerName', 'locationID', 'maxCapacity', 'centerAddr', 'centerPincode', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'center' => $center->fresh()->load('location'),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'center' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'CENTER_MASTER',
            $request->user()->id,
            'center',
            $center->centerID,
            'Center updated: '.$center->centerName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['center' => $result['record']]);
    }

    public function destroy(Request $request, Center $center): JsonResponse
    {
        ActivityLogger::record('DELETE', 'CENTER_MASTER', $request->user()->id, 'center', $center->centerID, 'Center soft-deleted: '.$center->centerName);

        $center->update([
            'status' => Center::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Center deleted.']);
    }
}

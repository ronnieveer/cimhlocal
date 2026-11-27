<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\VehicleMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VehicleMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = VehicleMaster::query()
            ->where('status', '!=', VehicleMaster::STATUS_DELETED)
            ->with([
                'center' => fn ($q) => $q->select('centerID', 'centerName'),
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'vehicleID',
            'sortColumns' => [
                'vehicleID' => 'vehicleID',
                'vehicleNumber' => 'vehicleNumber',
                'centerID' => 'centerID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['vehicleID', 'desc'],
            'select' => [
                'vehicleID',
                'centerID',
                'vehicleNumber',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['vehicleNumber'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'vehicleID' => ['type' => 'text', 'column' => 'vehicleID'],
                'vehicleNumber' => ['type' => 'text', 'column' => 'vehicleNumber'],
                'centerID' => ['type' => 'exact', 'column' => 'centerID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function centers(): JsonResponse
    {
        $centers = Center::query()
            ->where('status', 1)
            ->orderBy('centerName')
            ->get(['centerID', 'centerName', 'status']);

        return response()->json(['centers' => $centers]);
    }

    public function show(VehicleMaster $vehicle): JsonResponse
    {
        return response()->json(['vehicle' => $vehicle]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'centerID' => ['required', 'integer', 'exists:center_master,centerID'],
            'vehicleNumber' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9 -]+$/', 'unique:vehicle_master,vehicleNumber'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $vehicle = VehicleMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'VEHICLE_MASTER', $request->user()->id, 'vehicle', $vehicle->vehicleID, 'Vehicle created: '.$vehicle->vehicleNumber);

        $vehicle->refresh();

        return response()->json(['vehicle' => $vehicle], 201);
    }

    public function update(Request $request, VehicleMaster $vehicle): JsonResponse
    {
        $data = $request->validate([
            'centerID' => ['required', 'integer', 'exists:center_master,centerID'],
            'vehicleNumber' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9 -]+$/', 'unique:vehicle_master,vehicleNumber,'.$vehicle->vehicleID.',vehicleID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $vehicle,
            [
                'centerID' => $data['centerID'],
                'vehicleNumber' => $data['vehicleNumber'],
                'status' => $data['status'] ?? $vehicle->status,
            ],
            ['centerID', 'vehicleNumber', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'vehicle' => $vehicle->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'vehicle' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'VEHICLE_MASTER',
            $request->user()->id,
            'vehicle',
            $vehicle->vehicleID,
            'Vehicle updated: '.$vehicle->vehicleNumber,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['vehicle' => $result['record']]);
    }

    public function destroy(Request $request, VehicleMaster $vehicle): JsonResponse
    {
        ActivityLogger::record('DELETE', 'VEHICLE_MASTER', $request->user()->id, 'vehicle', $vehicle->vehicleID, 'Vehicle soft-deleted: '.$vehicle->vehicleNumber);

        $vehicle->update([
            'status' => VehicleMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Vehicle deleted.']);
    }
}

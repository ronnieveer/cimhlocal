<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicineTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = MedicineTypeMaster::query()
            ->where('status', '!=', MedicineTypeMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'medicineTypeID',
            'sortColumns' => [
                'medicineTypeID' => 'medicineTypeID',
                'medicineTypeName' => 'medicineTypeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['medicineTypeID', 'desc'],
            'select' => [
                'medicineTypeID',
                'medicineTypeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['medicineTypeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'medicineTypeID' => ['type' => 'text', 'column' => 'medicineTypeID'],
                'medicineTypeName' => ['type' => 'text', 'column' => 'medicineTypeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(MedicineTypeMaster $medicinetype): JsonResponse
    {
        return response()->json(['medicinetype' => $medicinetype]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'medicineTypeName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:medicinetype_master,medicineTypeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $medicinetype = MedicineTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'MEDICINETYPE_MASTER', $request->user()->id, 'medicinetype', $medicinetype->medicineTypeID, 'Medicine type created: '.$medicinetype->medicineTypeName);

        $medicinetype->refresh();

        return response()->json(['medicinetype' => $medicinetype], 201);
    }

    public function update(Request $request, MedicineTypeMaster $medicinetype): JsonResponse
    {
        $data = $request->validate([
            'medicineTypeName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:medicinetype_master,medicineTypeName,'.$medicinetype->medicineTypeID.',medicineTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $medicinetype,
            [
                'medicineTypeName' => $data['medicineTypeName'],
                'status' => $data['status'] ?? $medicinetype->status,
            ],
            ['medicineTypeName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'medicinetype' => $medicinetype->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'medicinetype' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'MEDICINETYPE_MASTER',
            $request->user()->id,
            'medicinetype',
            $medicinetype->medicineTypeID,
            'Medicine type updated: '.$medicinetype->medicineTypeName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['medicinetype' => $result['record']]);
    }

    public function destroy(Request $request, MedicineTypeMaster $medicinetype): JsonResponse
    {
        ActivityLogger::record('DELETE', 'MEDICINETYPE_MASTER', $request->user()->id, 'medicinetype', $medicinetype->medicineTypeID, 'Medicine type soft-deleted: '.$medicinetype->medicineTypeName);

        $medicinetype->update([
            'status' => MedicineTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Medicine type deleted.']);
    }
}

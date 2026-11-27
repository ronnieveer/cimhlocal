<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicineCategoryMaster;
use App\Models\MedicineMaster;
use App\Models\MedicineTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = MedicineMaster::query()
            ->where('status', '!=', MedicineMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'medicineCategory' => fn ($q) => $q->select('medicineCategoryID', 'medicineCategoryName'),
                'medicineType' => fn ($q) => $q->select('medicineTypeID', 'medicineTypeName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'medicineMasterID',
            'sortColumns' => [
                'medicineMasterID' => 'medicineMasterID',
                'medicineName' => 'medicineName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['medicineName', 'asc'],
            'select' => [
                'medicineMasterID',
                'medicineCategoryID',
                'medicineTypeID',
                'medicineName',
                'medicineVolume',
                'medicinePackage',
                'medicineQty',
                'medicineRate',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['medicineName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'medicineMasterID' => ['type' => 'text', 'column' => 'medicineMasterID'],
                'medicineCategoryID' => ['type' => 'exact', 'column' => 'medicineCategoryID'],
                'medicineTypeID' => ['type' => 'exact', 'column' => 'medicineTypeID'],
                'medicineName' => ['type' => 'text', 'column' => 'medicineName'],
                'medicineVolume' => ['type' => 'text', 'column' => 'medicineVolume'],
                'medicinePackage' => ['type' => 'text', 'column' => 'medicinePackage'],
                'medicineQty' => ['type' => 'number', 'column' => 'medicineQty'],
                'medicineRate' => ['type' => 'number', 'column' => 'medicineRate'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(MedicineMaster $medicine): JsonResponse
    {
        return response()->json(['medicine' => $medicine->load(['medicineCategory', 'medicineType'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'medicineCategoryID' => ['required', 'integer', 'exists:medicine_category_master,medicineCategoryID'],
            'medicineTypeID' => ['required', 'integer', 'exists:medicinetype_master,medicineTypeID'],
            'medicineName' => ['required', 'string', 'max:100'],
            'medicineVolume' => ['nullable', 'string', 'max:20'],
            'medicinePackage' => ['nullable', 'string', 'max:20'],
            'medicineQty' => ['nullable', 'integer', 'min:0'],
            'medicineRate' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $medicine = MedicineMaster::create($data + [
            'medicineQty' => $data['medicineQty'] ?? 0,
            'medicineRate' => $data['medicineRate'] ?? 0,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'MEDICINE_MASTER', $request->user()->id, 'medicine', $medicine->medicineMasterID, 'Medicine created: '.$medicine->medicineName);

        $medicine->refresh();

        return response()->json(['medicine' => $medicine->load(['medicineCategory', 'medicineType'])], 201);
    }

    public function update(Request $request, MedicineMaster $medicine): JsonResponse
    {
        $data = $request->validate([
            'medicineCategoryID' => ['required', 'integer', 'exists:medicine_category_master,medicineCategoryID'],
            'medicineTypeID' => ['required', 'integer', 'exists:medicinetype_master,medicineTypeID'],
            'medicineName' => ['required', 'string', 'max:100'],
            'medicineVolume' => ['nullable', 'string', 'max:20'],
            'medicinePackage' => ['nullable', 'string', 'max:20'],
            'medicineQty' => ['nullable', 'integer', 'min:0'],
            'medicineRate' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $medicine,
            [
                'medicineCategoryID' => $data['medicineCategoryID'],
                'medicineTypeID' => $data['medicineTypeID'],
                'medicineName' => $data['medicineName'],
                'medicineVolume' => $data['medicineVolume'] ?? $medicine->medicineVolume,
                'medicinePackage' => $data['medicinePackage'] ?? $medicine->medicinePackage,
                'medicineQty' => $data['medicineQty'] ?? $medicine->medicineQty,
                'medicineRate' => $data['medicineRate'] ?? $medicine->medicineRate,
                'status' => $data['status'] ?? $medicine->status,
            ],
            ['medicineCategoryID', 'medicineTypeID', 'medicineName', 'medicineVolume', 'medicinePackage', 'medicineQty', 'medicineRate', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'medicine' => $medicine->fresh()->load(['medicineCategory', 'medicineType']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'medicine' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'MEDICINE_MASTER',
            $request->user()->id,
            'medicine',
            $medicine->medicineMasterID,
            'Medicine updated: '.$medicine->medicineName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['medicine' => $result['record']]);
    }

    public function destroy(Request $request, MedicineMaster $medicine): JsonResponse
    {
        ActivityLogger::record('DELETE', 'MEDICINE_MASTER', $request->user()->id, 'medicine', $medicine->medicineMasterID, 'Medicine soft-deleted: '.$medicine->medicineName);

        $medicine->update([
            'status' => MedicineMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Medicine deleted.']);
    }

    /**
     * Dropdown options for the medicine form (category + type) gated only by
     * read access on the medicine master itself.
     */
    public function dependencies(): JsonResponse
    {
        $categories = MedicineCategoryMaster::query()
            ->where('status', MedicineCategoryMaster::STATUS_ACTIVE)
            ->orderBy('medicineCategoryName')
            ->get(['medicineCategoryID', 'medicineCategoryName', 'status']);

        $types = MedicineTypeMaster::query()
            ->where('status', MedicineTypeMaster::STATUS_ACTIVE)
            ->orderBy('medicineTypeName')
            ->get(['medicineTypeID', 'medicineTypeName', 'status']);

        return response()->json([
            'medicineCategories' => $categories,
            'medicineTypes' => $types,
        ]);
    }
}

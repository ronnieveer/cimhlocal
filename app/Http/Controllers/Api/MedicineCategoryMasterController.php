<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicineCategoryMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineCategoryMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = MedicineCategoryMaster::query()
            ->where('status', '!=', MedicineCategoryMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'medicineCategoryID',
            'sortColumns' => [
                'medicineCategoryID' => 'medicineCategoryID',
                'medicineCategoryName' => 'medicineCategoryName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['medicineCategoryID', 'desc'],
            'select' => [
                'medicineCategoryID',
                'medicineCategoryName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['medicineCategoryName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'medicineCategoryID' => ['type' => 'text', 'column' => 'medicineCategoryID'],
                'medicineCategoryName' => ['type' => 'text', 'column' => 'medicineCategoryName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(MedicineCategoryMaster $medicinecategory): JsonResponse
    {
        return response()->json(['medicinecategory' => $medicinecategory]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'medicineCategoryName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:medicine_category_master,medicineCategoryName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $medicinecategory = MedicineCategoryMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'MEDICINECATEGORY_MASTER', $request->user()->id, 'medicinecategory', $medicinecategory->medicineCategoryID, 'Medicine category created: '.$medicinecategory->medicineCategoryName);

        $medicinecategory->refresh();

        return response()->json(['medicinecategory' => $medicinecategory], 201);
    }

    public function update(Request $request, MedicineCategoryMaster $medicinecategory): JsonResponse
    {
        $data = $request->validate([
            'medicineCategoryName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:medicine_category_master,medicineCategoryName,'.$medicinecategory->medicineCategoryID.',medicineCategoryID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $medicinecategory,
            [
                'medicineCategoryName' => $data['medicineCategoryName'],
                'status' => $data['status'] ?? $medicinecategory->status,
            ],
            ['medicineCategoryName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'medicinecategory' => $medicinecategory->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'medicinecategory' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'MEDICINECATEGORY_MASTER',
            $request->user()->id,
            'medicinecategory',
            $medicinecategory->medicineCategoryID,
            'Medicine category updated: '.$medicinecategory->medicineCategoryName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['medicinecategory' => $result['record']]);
    }

    public function destroy(Request $request, MedicineCategoryMaster $medicinecategory): JsonResponse
    {
        ActivityLogger::record('DELETE', 'MEDICINECATEGORY_MASTER', $request->user()->id, 'medicinecategory', $medicinecategory->medicineCategoryID, 'Medicine category soft-deleted: '.$medicinecategory->medicineCategoryName);

        $medicinecategory->update([
            'status' => MedicineCategoryMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Medicine category deleted.']);
    }
}

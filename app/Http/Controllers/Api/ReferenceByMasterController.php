<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReferenceByMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferenceByMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = ReferenceByMaster::query()
            ->where('status', '!=', ReferenceByMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'referenceByID',
            'sortColumns' => [
                'referenceByID' => 'referenceByID',
                'referenceByName' => 'referenceByName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['referenceByID', 'desc'],
            'select' => [
                'referenceByID',
                'referenceByName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['referenceByName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'referenceByID' => ['type' => 'text', 'column' => 'referenceByID'],
                'referenceByName' => ['type' => 'text', 'column' => 'referenceByName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(ReferenceByMaster $referenceby): JsonResponse
    {
        return response()->json(['referenceby' => $referenceby]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'referenceByName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:referenceby_master,referenceByName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $referenceby = ReferenceByMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'REFERENCEBY_MASTER', $request->user()->id, 'referenceby', $referenceby->referenceByID, 'Reference by created: '.$referenceby->referenceByName);

        $referenceby->refresh();

        return response()->json(['referenceby' => $referenceby], 201);
    }

    public function update(Request $request, ReferenceByMaster $referenceby): JsonResponse
    {
        $data = $request->validate([
            'referenceByName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:referenceby_master,referenceByName,'.$referenceby->referenceByID.',referenceByID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $referenceby,
            [
                'referenceByName' => $data['referenceByName'],
                'status' => $data['status'] ?? $referenceby->status,
            ],
            ['referenceByName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'referenceby' => $referenceby->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'referenceby' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'REFERENCEBY_MASTER',
            $request->user()->id,
            'referenceby',
            $referenceby->referenceByID,
            'Reference by updated: '.$referenceby->referenceByName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['referenceby' => $result['record']]);
    }

    public function destroy(Request $request, ReferenceByMaster $referenceby): JsonResponse
    {
        ActivityLogger::record('DELETE', 'REFERENCEBY_MASTER', $request->user()->id, 'referenceby', $referenceby->referenceByID, 'Reference by soft-deleted: '.$referenceby->referenceByName);

        $referenceby->update([
            'status' => ReferenceByMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Reference by deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BloodGroupMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BloodGroupMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = BloodGroupMaster::query()
            ->where('status', '!=', BloodGroupMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'bloodGroupID',
            'sortColumns' => [
                'bloodGroupID' => 'bloodGroupID',
                'bloodGroupName' => 'bloodGroupName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['bloodGroupID', 'desc'],
            'select' => [
                'bloodGroupID',
                'bloodGroupName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['bloodGroupName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'bloodGroupID' => ['type' => 'text', 'column' => 'bloodGroupID'],
                'bloodGroupName' => ['type' => 'text', 'column' => 'bloodGroupName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(BloodGroupMaster $bloodgroup): JsonResponse
    {
        return response()->json(['bloodGroup' => $bloodgroup]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bloodGroupName' => ['required', 'string', 'max:5', 'regex:/^[A-Za-z+-]+$/', 'unique:bloodgroup_master,bloodGroupName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $bloodgroup = BloodGroupMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'BLOODGROUP_MASTER', $request->user()->id, 'bloodGroup', $bloodgroup->bloodGroupID, 'Blood Group created: '.$bloodgroup->bloodGroupName);

        $bloodgroup->refresh();

        return response()->json(['bloodGroup' => $bloodgroup], 201);
    }

    public function update(Request $request, BloodGroupMaster $bloodgroup): JsonResponse
    {
        $data = $request->validate([
            'bloodGroupName' => ['required', 'string', 'max:5', 'regex:/^[A-Za-z+-]+$/', 'unique:bloodgroup_master,bloodGroupName,'.$bloodgroup->bloodGroupID.',bloodGroupID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $bloodgroup,
            [
                'bloodGroupName' => $data['bloodGroupName'],
                'status' => $data['status'] ?? $bloodgroup->status,
            ],
            ['bloodGroupName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'bloodGroup' => $bloodgroup->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'bloodGroup' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'BLOODGROUP_MASTER',
            $request->user()->id,
            'bloodGroup',
            $bloodgroup->bloodGroupID,
            'Blood Group updated: '.$bloodgroup->bloodGroupName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['bloodGroup' => $result['record']]);
    }

    public function destroy(Request $request, BloodGroupMaster $bloodgroup): JsonResponse
    {
        ActivityLogger::record('DELETE', 'BLOODGROUP_MASTER', $request->user()->id, 'bloodGroup', $bloodgroup->bloodGroupID, 'Blood Group soft-deleted: '.$bloodgroup->bloodGroupName);

        $bloodgroup->update([
            'status' => BloodGroupMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Blood Group deleted.']);
    }
}

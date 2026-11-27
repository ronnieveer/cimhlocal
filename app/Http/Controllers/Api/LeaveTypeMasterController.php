<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = LeaveTypeMaster::query()
            ->where('status', '!=', LeaveTypeMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'leaveTypeID',
            'sortColumns' => [
                'leaveTypeID' => 'leaveTypeID',
                'leaveTypeName' => 'leaveTypeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['leaveTypeID', 'desc'],
            'select' => [
                'leaveTypeID',
                'leaveTypeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['leaveTypeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'leaveTypeID' => ['type' => 'text', 'column' => 'leaveTypeID'],
                'leaveTypeName' => ['type' => 'text', 'column' => 'leaveTypeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(LeaveTypeMaster $leavetype): JsonResponse
    {
        return response()->json(['leavetype' => $leavetype]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'leaveTypeName' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z ]+$/', 'unique:leavetype_master,leaveTypeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $leavetype = LeaveTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'LEAVETYPE_MASTER', $request->user()->id, 'leavetype', $leavetype->leaveTypeID, 'Leave type created: '.$leavetype->leaveTypeName);

        $leavetype->refresh();

        return response()->json(['leavetype' => $leavetype], 201);
    }

    public function update(Request $request, LeaveTypeMaster $leavetype): JsonResponse
    {
        $data = $request->validate([
            'leaveTypeName' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z ]+$/', 'unique:leavetype_master,leaveTypeName,'.$leavetype->leaveTypeID.',leaveTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $leavetype,
            [
                'leaveTypeName' => $data['leaveTypeName'],
                'status' => $data['status'] ?? $leavetype->status,
            ],
            ['leaveTypeName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'leavetype' => $leavetype->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'leavetype' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'LEAVETYPE_MASTER',
            $request->user()->id,
            'leavetype',
            $leavetype->leaveTypeID,
            'Leave type updated: '.$leavetype->leaveTypeName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['leavetype' => $result['record']]);
    }

    public function destroy(Request $request, LeaveTypeMaster $leavetype): JsonResponse
    {
        ActivityLogger::record('DELETE', 'LEAVETYPE_MASTER', $request->user()->id, 'leavetype', $leavetype->leaveTypeID, 'Leave type soft-deleted: '.$leavetype->leaveTypeName);

        $leavetype->update([
            'status' => LeaveTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Leave type deleted.']);
    }
}

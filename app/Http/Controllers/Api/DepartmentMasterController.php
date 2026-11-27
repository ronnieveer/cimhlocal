<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DepartmentMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = DepartmentMaster::query()
            // Soft-deleted departments stay in the database but never come back
            ->where('status', '!=', DepartmentMaster::STATUS_DELETED)
            // "Updated By" display name (batched fetch, only id + name)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'departmentID',
            'sortColumns' => [
                'departmentID' => 'departmentID',
                'departmentName' => 'departmentName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['departmentID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'departmentID',
                'departmentName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['departmentName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'departmentID' => ['type' => 'text', 'column' => 'departmentID'],
                'departmentName' => ['type' => 'text', 'column' => 'departmentName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(DepartmentMaster $department): JsonResponse
    {
        return response()->json(['department' => $department]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'departmentName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:department_master,departmentName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $department = DepartmentMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'DEPARTMENT_MASTER', $request->user()->id, 'department', $department->departmentID, 'Department created: '.$department->departmentName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $department->refresh();

        return response()->json(['department' => $department], 201);
    }

    public function update(Request $request, DepartmentMaster $department): JsonResponse
    {
        $data = $request->validate([
            'departmentName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:department_master,departmentName,'.$department->departmentID.',departmentID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $department,
            ['departmentName' => $data['departmentName'], 'status' => $data['status'] ?? $department->status],
            ['departmentName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'department' => $department->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'department' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'DEPARTMENT_MASTER',
            $request->user()->id,
            'department',
            $department->departmentID,
            'Department updated: '.$department->departmentName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['department' => $result['record']]);
    }

    public function destroy(Request $request, DepartmentMaster $department): JsonResponse
    {
        ActivityLogger::record('DELETE', 'DEPARTMENT_MASTER', $request->user()->id, 'department', $department->departmentID, 'Department soft-deleted: '.$department->departmentName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $department->update([
            'status' => DepartmentMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Department deleted.']);
    }
}

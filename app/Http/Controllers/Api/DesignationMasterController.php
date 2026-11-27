<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DesignationMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesignationMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = DesignationMaster::query()
            // Soft-deleted designations stay in the database but never come back
            ->where('status', '!=', DesignationMaster::STATUS_DELETED)
            // Parent department name (batched fetch, only departmentID + name)
            // and the "Updated By" display name (batched fetch, only id + name)
            ->with([
                'department' => fn ($q) => $q->select('departmentID', 'departmentName'),
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'designationID',
            'sortColumns' => [
                'designationID' => 'designationID',
                'designationName' => 'designationName',
                'departmentID' => 'departmentID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['designationID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'designationID',
                'designationName',
                'departmentID',
                'addCLflag',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['designationName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'designationID' => ['type' => 'text', 'column' => 'designationID'],
                'designationName' => ['type' => 'text', 'column' => 'designationName'],
                'departmentID' => ['type' => 'exact', 'column' => 'departmentID'],
                'addCLflag' => ['type' => 'exact', 'column' => 'addCLflag'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(DesignationMaster $designation): JsonResponse
    {
        return response()->json(['designation' => $designation]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'designationName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:designation_master,designationName'],
            'departmentID' => ['required', 'integer', 'exists:department_master,departmentID'],
            'addCLflag' => ['nullable', 'integer', 'in:0,1'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $designation = DesignationMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'addCLflag' => $data['addCLflag'] ?? 0,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'DESIGNATION_MASTER', $request->user()->id, 'designation', $designation->designationID, 'Designation created: '.$designation->designationName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $designation->refresh();

        return response()->json(['designation' => $designation], 201);
    }

    public function update(Request $request, DesignationMaster $designation): JsonResponse
    {
        $data = $request->validate([
            'designationName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:designation_master,designationName,'.$designation->designationID.',designationID'],
            'departmentID' => ['required', 'integer', 'exists:department_master,departmentID'],
            'addCLflag' => ['nullable', 'integer', 'in:0,1'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $designation,
            [
                'designationName' => $data['designationName'],
                'departmentID' => $data['departmentID'],
                'addCLflag' => $data['addCLflag'] ?? $designation->addCLflag,
                'status' => $data['status'] ?? $designation->status,
            ],
            ['designationName', 'departmentID', 'addCLflag', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'designation' => $designation->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'designation' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'DESIGNATION_MASTER',
            $request->user()->id,
            'designation',
            $designation->designationID,
            'Designation updated: '.$designation->designationName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['designation' => $result['record']]);
    }

    public function destroy(Request $request, DesignationMaster $designation): JsonResponse
    {
        ActivityLogger::record('DELETE', 'DESIGNATION_MASTER', $request->user()->id, 'designation', $designation->designationID, 'Designation soft-deleted: '.$designation->designationName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $designation->update([
            'status' => DesignationMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Designation deleted.']);
    }
}

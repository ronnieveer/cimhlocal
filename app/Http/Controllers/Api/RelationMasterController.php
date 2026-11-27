<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RelationMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RelationMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = RelationMaster::query()
            // Soft-deleted relations stay in the database but never come back
            ->where('status', '!=', RelationMaster::STATUS_DELETED)
            // The "Updated By" display name (batched fetch, only id + name)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'relationID',
            'sortColumns' => [
                'relationID' => 'relationID',
                'relationName' => 'relationName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['relationID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'relationID',
                'relationName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['relationName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'relationID' => ['type' => 'text', 'column' => 'relationID'],
                'relationName' => ['type' => 'text', 'column' => 'relationName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(RelationMaster $relation): JsonResponse
    {
        return response()->json(['relation' => $relation]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'relationName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:relation_master,relationName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $relation = RelationMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'RELATION_MASTER', $request->user()->id, 'relation', $relation->relationID, 'Relation created: '.$relation->relationName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $relation->refresh();

        return response()->json(['relation' => $relation], 201);
    }

    public function update(Request $request, RelationMaster $relation): JsonResponse
    {
        $data = $request->validate([
            'relationName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:relation_master,relationName,'.$relation->relationID.',relationID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $relation,
            [
                'relationName' => $data['relationName'],
                'status' => $data['status'] ?? $relation->status,
            ],
            ['relationName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'relation' => $relation->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'relation' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'RELATION_MASTER',
            $request->user()->id,
            'relation',
            $relation->relationID,
            'Relation updated: '.$relation->relationName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['relation' => $result['record']]);
    }

    public function destroy(Request $request, RelationMaster $relation): JsonResponse
    {
        ActivityLogger::record('DELETE', 'RELATION_MASTER', $request->user()->id, 'relation', $relation->relationID, 'Relation soft-deleted: '.$relation->relationName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $relation->update([
            'status' => RelationMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Relation deleted.']);
    }
}

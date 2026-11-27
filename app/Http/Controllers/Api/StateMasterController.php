<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StateMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StateMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = StateMaster::query()
            // Soft-deleted states stay in the database but never come back
            ->where('status', '!=', StateMaster::STATUS_DELETED)
            // "Updated By" display name (batched fetch, only id + name)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'stateID',
            'sortColumns' => [
                'stateID' => 'stateID',
                'stateName' => 'stateName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['stateID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'stateID',
                'stateName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['stateName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'stateID' => ['type' => 'text', 'column' => 'stateID'],
                'stateName' => ['type' => 'text', 'column' => 'stateName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(StateMaster $state): JsonResponse
    {
        return response()->json(['state' => $state]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'stateName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:state_master,stateName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $state = StateMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'STATE_MASTER', $request->user()->id, 'state', $state->stateID, 'State created: '.$state->stateName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $state->refresh();

        return response()->json(['state' => $state], 201);
    }

    public function update(Request $request, StateMaster $state): JsonResponse
    {
        $data = $request->validate([
            'stateName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:state_master,stateName,'.$state->stateID.',stateID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $state,
            ['stateName' => $data['stateName'], 'status' => $data['status'] ?? $state->status],
            ['stateName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'state' => $state->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'state' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'STATE_MASTER',
            $request->user()->id,
            'state',
            $state->stateID,
            'State updated: '.$state->stateName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['state' => $result['record']]);
    }

    public function destroy(Request $request, StateMaster $state): JsonResponse
    {
        ActivityLogger::record('DELETE', 'STATE_MASTER', $request->user()->id, 'state', $state->stateID, 'State soft-deleted: '.$state->stateName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $state->update([
            'status' => StateMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'State deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LocationMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = LocationMaster::query()
            // Soft-deleted locations stay in the database but never come back
            ->where('status', '!=', LocationMaster::STATUS_DELETED)
            // Parent state name (batched fetch, only stateID + name) and the
            // "Updated By" display name (batched fetch, only id + name)
            ->with([
                'state' => fn ($q) => $q->select('stateID', 'stateName'),
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'locationID',
            'sortColumns' => [
                'locationID' => 'locationID',
                'locationName' => 'locationName',
                'stateID' => 'stateID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['locationID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'locationID',
                'locationName',
                'stateID',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['locationName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'locationID' => ['type' => 'text', 'column' => 'locationID'],
                'locationName' => ['type' => 'text', 'column' => 'locationName'],
                'stateID' => ['type' => 'exact', 'column' => 'stateID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(LocationMaster $location): JsonResponse
    {
        return response()->json(['location' => $location]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'locationName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:location_master,locationName'],
            'stateID' => ['required', 'integer', 'exists:state_master,stateID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $location = LocationMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'LOCATION_MASTER', $request->user()->id, 'location', $location->locationID, 'Location created: '.$location->locationName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $location->refresh();

        return response()->json(['location' => $location], 201);
    }

    public function update(Request $request, LocationMaster $location): JsonResponse
    {
        $data = $request->validate([
            'locationName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:location_master,locationName,'.$location->locationID.',locationID'],
            'stateID' => ['required', 'integer', 'exists:state_master,stateID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $location,
            [
                'locationName' => $data['locationName'],
                'stateID' => $data['stateID'],
                'status' => $data['status'] ?? $location->status,
            ],
            ['locationName', 'stateID', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'location' => $location->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'location' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'LOCATION_MASTER',
            $request->user()->id,
            'location',
            $location->locationID,
            'Location updated: '.$location->locationName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['location' => $result['record']]);
    }

    public function destroy(Request $request, LocationMaster $location): JsonResponse
    {
        ActivityLogger::record('DELETE', 'LOCATION_MASTER', $request->user()->id, 'location', $location->locationID, 'Location soft-deleted: '.$location->locationName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $location->update([
            'status' => LocationMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Location deleted.']);
    }
}

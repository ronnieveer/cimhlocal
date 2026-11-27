<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CityMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = CityMaster::query()
            // Soft-deleted cities stay in the database but never come back
            ->where('status', '!=', CityMaster::STATUS_DELETED)
            // "Updated By" display name (batched fetch, only id + name)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'cityID',
            'sortColumns' => [
                'cityID' => 'cityID',
                'cityName' => 'cityName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['cityID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'cityID',
                'cityName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['cityName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'cityID' => ['type' => 'text', 'column' => 'cityID'],
                'cityName' => ['type' => 'text', 'column' => 'cityName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(CityMaster $city): JsonResponse
    {
        return response()->json(['city' => $city]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cityName' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z ]+$/', 'unique:city_master,cityName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $city = CityMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'CITY_MASTER', $request->user()->id, 'city', $city->cityID, 'City created: '.$city->cityName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $city->refresh();

        return response()->json(['city' => $city], 201);
    }

    public function update(Request $request, CityMaster $city): JsonResponse
    {
        $data = $request->validate([
            'cityName' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z ]+$/', 'unique:city_master,cityName,'.$city->cityID.',cityID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $city,
            ['cityName' => $data['cityName'], 'status' => $data['status'] ?? $city->status],
            ['cityName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'city' => $city->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'city' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'CITY_MASTER',
            $request->user()->id,
            'city',
            $city->cityID,
            'City updated: '.$city->cityName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['city' => $result['record']]);
    }

    public function destroy(Request $request, CityMaster $city): JsonResponse
    {
        ActivityLogger::record('DELETE', 'CITY_MASTER', $request->user()->id, 'city', $city->cityID, 'City soft-deleted: '.$city->cityName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $city->update([
            'status' => CityMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'City deleted.']);
    }
}

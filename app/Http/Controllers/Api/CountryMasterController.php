<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CountryMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CountryMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = CountryMaster::query()
            // Soft-deleted countries stay in the database but never come back
            ->where('status', '!=', CountryMaster::STATUS_DELETED)
            // "Updated By" display name (batched fetch, only id + name)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'countryID',
            'sortColumns' => [
                'countryID' => 'countryID',
                'countryName' => 'countryName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['countryID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'countryID',
                'countryName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['countryName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'countryID' => ['type' => 'text', 'column' => 'countryID'],
                'countryName' => ['type' => 'text', 'column' => 'countryName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(CountryMaster $country): JsonResponse
    {
        return response()->json(['country' => $country]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'countryName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:country_master,countryName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $country = CountryMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'COUNTRY_MASTER', $request->user()->id, 'country', $country->countryID, 'Country created: '.$country->countryName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $country->refresh();

        return response()->json(['country' => $country], 201);
    }

    public function update(Request $request, CountryMaster $country): JsonResponse
    {
        $data = $request->validate([
            'countryName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:country_master,countryName,'.$country->countryID.',countryID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $country,
            ['countryName' => $data['countryName'], 'status' => $data['status'] ?? $country->status],
            ['countryName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'country' => $country->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'country' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'COUNTRY_MASTER',
            $request->user()->id,
            'country',
            $country->countryID,
            'Country updated: '.$country->countryName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['country' => $result['record']]);
    }

    public function destroy(Request $request, CountryMaster $country): JsonResponse
    {
        ActivityLogger::record('DELETE', 'COUNTRY_MASTER', $request->user()->id, 'country', $country->countryID, 'Country soft-deleted: '.$country->countryName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $country->update([
            'status' => CountryMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Country deleted.']);
    }
}

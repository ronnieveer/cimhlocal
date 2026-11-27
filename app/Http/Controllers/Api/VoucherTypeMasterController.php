<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VoucherTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = VoucherTypeMaster::query()
            // Soft-deleted voucher types stay in the database but never come back
            ->where('status', '!=', VoucherTypeMaster::STATUS_DELETED)
            // "Updated By" display name (batched fetch, only id + name)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'voucherTypeID',
            'sortColumns' => [
                'voucherTypeID' => 'voucherTypeID',
                'voucherTypeName' => 'voucherTypeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['voucherTypeID', 'desc'],
            // Lightweight list columns - the master rows are tiny so all fields
            // used by the list UI are returned here (spec section 29).
            'select' => [
                'voucherTypeID',
                'voucherTypeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['voucherTypeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'voucherTypeID' => ['type' => 'text', 'column' => 'voucherTypeID'],
                'voucherTypeName' => ['type' => 'text', 'column' => 'voucherTypeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    /**
     * Single record - the authoritative snapshot used when the edit form
     * opens (original values + optimistic version for the conditional save).
     */
    public function show(VoucherTypeMaster $vouchertype): JsonResponse
    {
        return response()->json(['vouchertype' => $vouchertype]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'voucherTypeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:voucher_type_master,voucherTypeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $vouchertype = VoucherTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            // On the first insert the record is marked as updated by the same
            // user (created == modified until a later edit happens)
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'VOUCHER_TYPE_MASTER', $request->user()->id, 'vouchertype', $vouchertype->voucherTypeID, 'Voucher type created: '.$vouchertype->voucherTypeName);

        // The response is the authoritative snapshot (database defaults like
        // `version`, server timestamps) - reload it so callers never see a
        // half-populated instance.
        $vouchertype->refresh();

        return response()->json(['vouchertype' => $vouchertype], 201);
    }

    public function update(Request $request, VoucherTypeMaster $vouchertype): JsonResponse
    {
        $data = $request->validate([
            'voucherTypeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:voucher_type_master,voucherTypeName,'.$vouchertype->voucherTypeID.',voucherTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            // Optimistic-concurrency token: the version the client snapshot
            // was loaded with. Server compares it in the conditional UPDATE.
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $vouchertype,
            ['voucherTypeName' => $data['voucherTypeName'], 'status' => $data['status'] ?? $vouchertype->status],
            ['voucherTypeName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                // Latest server state so the client can offer "Reload Latest".
                'vouchertype' => $vouchertype->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'vouchertype' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'VOUCHER_TYPE_MASTER',
            $request->user()->id,
            'vouchertype',
            $vouchertype->voucherTypeID,
            'Voucher type updated: '.$vouchertype->voucherTypeName,
            // Audit only the fields that actually changed - never unchanged ones.
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['vouchertype' => $result['record']]);
    }

    public function destroy(Request $request, VoucherTypeMaster $vouchertype): JsonResponse
    {
        ActivityLogger::record('DELETE', 'VOUCHER_TYPE_MASTER', $request->user()->id, 'vouchertype', $vouchertype->voucherTypeID, 'Voucher type soft-deleted: '.$vouchertype->voucherTypeName);

        // Soft delete only: the row is never removed - it is re-flagged as
        // inactive so it drops out of the default (active) list while staying
        // recoverable through the inactive view.
        $vouchertype->update([
            'status' => VoucherTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Voucher type deleted.']);
    }
}

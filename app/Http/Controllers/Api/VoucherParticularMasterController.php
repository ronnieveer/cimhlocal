<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\VoucherParticularMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VoucherParticularMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = VoucherParticularMaster::query()
            ->where('status', '!=', VoucherParticularMaster::STATUS_DELETED)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'voucherParticularID',
            'sortColumns' => [
                'voucherParticularID' => 'voucherParticularID',
                'voucherParticularName' => 'voucherParticularName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['voucherParticularID', 'desc'],
            'select' => [
                'voucherParticularID',
                'voucherParticularName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['voucherParticularName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'voucherParticularID' => ['type' => 'text', 'column' => 'voucherParticularID'],
                'voucherParticularName' => ['type' => 'text', 'column' => 'voucherParticularName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(VoucherParticularMaster $voucherparticular): JsonResponse
    {
        return response()->json(['voucherparticular' => $voucherparticular]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'voucherParticularName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9 &.\/()-]+$/', 'unique:voucher_particular_master,voucherParticularName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $voucherparticular = VoucherParticularMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'VOUCHER_PARTICULAR_MASTER', $request->user()->id, 'voucherparticular', $voucherparticular->voucherParticularID, 'Voucher particular created: '.$voucherparticular->voucherParticularName);

        $voucherparticular->refresh();

        return response()->json(['voucherparticular' => $voucherparticular], 201);
    }

    public function update(Request $request, VoucherParticularMaster $voucherparticular): JsonResponse
    {
        $data = $request->validate([
            'voucherParticularName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9 &.\/()-]+$/', 'unique:voucher_particular_master,voucherParticularName,'.$voucherparticular->voucherParticularID.',voucherParticularID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $voucherparticular,
            ['voucherParticularName' => $data['voucherParticularName'], 'status' => $data['status'] ?? $voucherparticular->status],
            ['voucherParticularName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'voucherparticular' => $voucherparticular->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'voucherparticular' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'VOUCHER_PARTICULAR_MASTER',
            $request->user()->id,
            'voucherparticular',
            $voucherparticular->voucherParticularID,
            'Voucher particular updated: '.$voucherparticular->voucherParticularName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['voucherparticular' => $result['record']]);
    }

    public function destroy(Request $request, VoucherParticularMaster $voucherparticular): JsonResponse
    {
        ActivityLogger::record('DELETE', 'VOUCHER_PARTICULAR_MASTER', $request->user()->id, 'voucherparticular', $voucherparticular->voucherParticularID, 'Voucher particular soft-deleted: '.$voucherparticular->voucherParticularName);

        $voucherparticular->update([
            'status' => VoucherParticularMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Voucher particular deleted.']);
    }
}

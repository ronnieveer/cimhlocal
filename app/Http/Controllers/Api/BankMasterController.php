<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = BankMaster::query()
            ->where('status', '!=', BankMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'bankID',
            'sortColumns' => [
                'bankID' => 'bankID',
                'bankName' => 'bankName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['bankID', 'desc'],
            'select' => [
                'bankID',
                'bankName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['bankName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'in', 'column' => 'status'],
                'bankID' => ['type' => 'text', 'column' => 'bankID'],
                'bankName' => ['type' => 'text', 'column' => 'bankName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
                'createdFrom' => ['type' => 'dateFrom', 'column' => 'createdDateTime'],
                'createdTo' => ['type' => 'dateTo', 'column' => 'createdDateTime'],
                'modifiedFrom' => ['type' => 'dateFrom', 'column' => 'modifiedDateTime'],
                'modifiedTo' => ['type' => 'dateTo', 'column' => 'modifiedDateTime'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(BankMaster $bank): JsonResponse
    {
        return response()->json(['bank' => $bank]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bankName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:bank_master,bankName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $bank = BankMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'BANK_MASTER', $request->user()->id, 'bank', $bank->bankID, 'Bank created: '.$bank->bankName);

        $bank->refresh();

        return response()->json(['bank' => $bank], 201);
    }

    public function update(Request $request, BankMaster $bank): JsonResponse
    {
        $data = $request->validate([
            'bankName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:bank_master,bankName,'.$bank->bankID.',bankID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $bank,
            [
                'bankName' => $data['bankName'],
                'status' => $data['status'] ?? $bank->status,
            ],
            ['bankName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'bank' => $bank->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'bank' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'BANK_MASTER',
            $request->user()->id,
            'bank',
            $bank->bankID,
            'Bank updated: '.$bank->bankName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['bank' => $result['record']]);
    }

    public function destroy(Request $request, BankMaster $bank): JsonResponse
    {
        ActivityLogger::record('DELETE', 'BANK_MASTER', $request->user()->id, 'bank', $bank->bankID, 'Bank soft-deleted: '.$bank->bankName);

        $bank->update([
            'status' => BankMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Bank deleted.']);
    }
}

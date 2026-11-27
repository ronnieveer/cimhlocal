<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashInHandBookMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashInHandController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = CashInHandBookMaster::query()
            ->where('status', '!=', CashInHandBookMaster::STATUS_DELETED)
            ->with(['particular' => fn ($q) => $q->select('voucherParticularID', 'voucherParticularName'), 'center' => fn ($q) => $q->select('CenterID', 'CenterName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'transactionID',
            'sortColumns' => [
                'transactionID' => 'transactionID',
                'transactionDate' => 'transactionDate',
                'amount' => 'amount',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['transactionID', 'desc'],
            'select' => [
                'transactionID',
                'voucherID',
                'accesscenterID',
                'transactionDate',
                'payreceiveflag',
                'voucherParticularID',
                'accountID',
                'centerID',
                'narration',
                'amount',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['narration'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'transactionID' => ['type' => 'text', 'column' => 'transactionID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(CashInHandBookMaster $transaction): JsonResponse
    {
        $transaction->load(['particular', 'center', 'modifiedBy']);

        return response()->json(['transaction' => $transaction]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'transactionDate' => ['required', 'date'],
            'payreceiveflag' => ['required', 'integer', 'in:1,2'],
            'voucherParticularID' => ['required', 'integer'],
            'accountID' => ['nullable', 'integer'],
            'centerID' => ['nullable', 'integer'],
            'narration' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $row = CashInHandBookMaster::create($data + [
            'accesscenterID' => $request->user()->center_ids[0] ?? 1,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'CASH_IN_HAND', $request->user()->id, 'cashInHand', $row->transactionID, 'Cash in hand entry created.');

        $row->refresh();
        $row->load(['particular', 'center', 'modifiedBy']);

        return response()->json(['transaction' => $row], 201);
    }

    public function update(Request $request, CashInHandBookMaster $transaction): JsonResponse
    {
        $data = $request->validate([
            'transactionDate' => ['required', 'date'],
            'payreceiveflag' => ['required', 'integer', 'in:1,2'],
            'voucherParticularID' => ['required', 'integer'],
            'accountID' => ['nullable', 'integer'],
            'centerID' => ['nullable', 'integer'],
            'narration' => ['nullable', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $transaction->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'CASH_IN_HAND', $request->user()->id, 'cashInHand', $transaction->transactionID, 'Cash in hand entry updated.');

        return response()->json(['transaction' => $transaction->fresh(['particular', 'center', 'modifiedBy'])]);
    }

    public function destroy(CashInHandBookMaster $transaction): JsonResponse
    {
        ActivityLogger::record('DELETE', 'CASH_IN_HAND', request()->user()->id, 'cashInHand', $transaction->transactionID, 'Cash in hand entry soft-deleted.');

        $transaction->update([
            'status' => CashInHandBookMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Cash in hand entry deleted.']);
    }
}

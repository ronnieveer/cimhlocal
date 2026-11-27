<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashDenominationMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashDenominationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = CashDenominationMaster::query()
            ->where('status', '!=', CashDenominationMaster::STATUS_DELETED)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'cashDenominationID',
            'sortColumns' => [
                'cashDenominationID' => 'cashDenominationID',
                'denominationDate' => 'denominationDate',
                'denominationType' => 'denominationType',
                'totalAmount' => 'totalAmount',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['cashDenominationID', 'desc'],
            'select' => [
                'cashDenominationID',
                'denominationType',
                'denominationDate',
                'openingBal',
                'closingBal',
                'totalAmount',
                'cashInHand',
                'amountReceived',
                'accountCenterID',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => [],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'cashDenominationID' => ['type' => 'text', 'column' => 'cashDenominationID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(CashDenominationMaster $denomination): JsonResponse
    {
        return response()->json(['denomination' => $denomination]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'denominationType' => ['required', 'integer'],
            'denominationDate' => ['required', 'date'],
            'openingBal' => ['nullable', 'numeric'],
            'closingBal' => ['nullable', 'numeric'],
            'qty2000' => ['nullable', 'integer'],
            'qty1000' => ['nullable', 'integer'],
            'qty500' => ['nullable', 'integer'],
            'qty200' => ['nullable', 'integer'],
            'qty100' => ['nullable', 'integer'],
            'qty50' => ['nullable', 'integer'],
            'qty20' => ['nullable', 'integer'],
            'qty10' => ['nullable', 'integer'],
            'qty5' => ['nullable', 'integer'],
            'amt2000' => ['nullable', 'numeric'],
            'amt1000' => ['nullable', 'numeric'],
            'amt500' => ['nullable', 'numeric'],
            'amt200' => ['nullable', 'numeric'],
            'amt100' => ['nullable', 'numeric'],
            'amt50' => ['nullable', 'numeric'],
            'amt20' => ['nullable', 'numeric'],
            'amt10' => ['nullable', 'numeric'],
            'amt5' => ['nullable', 'numeric'],
            'amtCoins' => ['nullable', 'numeric'],
            'totalAmount' => ['nullable', 'numeric'],
            'cashInHand' => ['nullable', 'numeric'],
            'amountReceived' => ['nullable', 'numeric'],
            'accountCenterID' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $denom = CashDenominationMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'CASH_DENOMINATION', $request->user()->id, 'cashDenomination', $denom->cashDenominationID, 'Cash denomination created.');

        $denom->refresh();

        return response()->json(['denomination' => $denom], 201);
    }

    public function update(Request $request, CashDenominationMaster $denomination): JsonResponse
    {
        $data = $request->validate([
            'denominationType' => ['required', 'integer'],
            'denominationDate' => ['required', 'date'],
            'openingBal' => ['nullable', 'numeric'],
            'closingBal' => ['nullable', 'numeric'],
            'qty2000' => ['nullable', 'integer'],
            'qty1000' => ['nullable', 'integer'],
            'qty500' => ['nullable', 'integer'],
            'qty200' => ['nullable', 'integer'],
            'qty100' => ['nullable', 'integer'],
            'qty50' => ['nullable', 'integer'],
            'qty20' => ['nullable', 'integer'],
            'qty10' => ['nullable', 'integer'],
            'qty5' => ['nullable', 'integer'],
            'amt2000' => ['nullable', 'numeric'],
            'amt1000' => ['nullable', 'numeric'],
            'amt500' => ['nullable', 'numeric'],
            'amt200' => ['nullable', 'numeric'],
            'amt100' => ['nullable', 'numeric'],
            'amt50' => ['nullable', 'numeric'],
            'amt20' => ['nullable', 'numeric'],
            'amt10' => ['nullable', 'numeric'],
            'amt5' => ['nullable', 'numeric'],
            'amtCoins' => ['nullable', 'numeric'],
            'totalAmount' => ['nullable', 'numeric'],
            'cashInHand' => ['nullable', 'numeric'],
            'amountReceived' => ['nullable', 'numeric'],
            'accountCenterID' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $denomination->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'CASH_DENOMINATION', $request->user()->id, 'cashDenomination', $denomination->cashDenominationID, 'Cash denomination updated.');

        return response()->json(['denomination' => $denomination->fresh()]);
    }

    public function destroy(CashDenominationMaster $denomination): JsonResponse
    {
        ActivityLogger::record('DELETE', 'CASH_DENOMINATION', request()->user()->id, 'cashDenomination', $denomination->cashDenominationID, 'Cash denomination soft-deleted.');

        $denomination->update([
            'status' => CashDenominationMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Cash denomination deleted.']);
    }
}

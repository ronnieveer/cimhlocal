<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReceiptPaymentModeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceiptPaymentModeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = ReceiptPaymentModeMaster::query()
            ->where('status', '!=', ReceiptPaymentModeMaster::STATUS_DELETED)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'paymentModeID',
            'sortColumns' => [
                'paymentModeID' => 'paymentModeID',
                'paymentModeName' => 'paymentModeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['paymentModeName', 'asc'],
            'select' => [
                'paymentModeID',
                'paymentModeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['paymentModeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'paymentModeID' => ['type' => 'text', 'column' => 'paymentModeID'],
                'paymentModeName' => ['type' => 'text', 'column' => 'paymentModeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(ReceiptPaymentModeMaster $mode): JsonResponse
    {
        return response()->json(['mode' => $mode]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'paymentModeName' => ['required', 'string', 'max:60', 'unique:receipt_payment_mode_master,paymentModeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $mode = ReceiptPaymentModeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'RECEIPT_PAYMENT_MODE_MASTER', $request->user()->id, 'receiptPaymentMode', $mode->paymentModeID, 'Payment mode created: '.$mode->paymentModeName);

        $mode->refresh();

        return response()->json(['mode' => $mode], 201);
    }

    public function update(Request $request, ReceiptPaymentModeMaster $mode): JsonResponse
    {
        $data = $request->validate([
            'paymentModeName' => ['required', 'string', 'max:60', 'unique:receipt_payment_mode_master,paymentModeName,'.$mode->paymentModeID.',paymentModeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $mode->update([
            'paymentModeName' => $data['paymentModeName'],
            'status' => $data['status'] ?? $mode->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'RECEIPT_PAYMENT_MODE_MASTER', $request->user()->id, 'receiptPaymentMode', $mode->paymentModeID, 'Payment mode updated: '.$mode->paymentModeName);

        return response()->json(['mode' => $mode->fresh()]);
    }

    public function destroy(ReceiptPaymentModeMaster $mode): JsonResponse
    {
        ActivityLogger::record('DELETE', 'RECEIPT_PAYMENT_MODE_MASTER', request()->user()->id, 'receiptPaymentMode', $mode->paymentModeID, 'Payment mode soft-deleted: '.$mode->paymentModeName);

        $mode->update([
            'status' => ReceiptPaymentModeMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Payment mode deleted.']);
    }
}

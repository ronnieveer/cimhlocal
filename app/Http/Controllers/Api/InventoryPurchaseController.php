<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryPurchaseDetail;
use App\Models\InventoryPurchaseHeader;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryPurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = InventoryPurchaseHeader::query()
            ->where('status', '!=', InventoryPurchaseHeader::STATUS_DELETED)
            ->with(['supplier' => fn ($q) => $q->select('SupplierID', 'SupplierName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details')
            ->withSum('details', 'quantity')
            ->withSum('details', 'amount');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'invPurchaseID',
            'sortColumns' => [
                'invPurchaseID' => 'invPurchaseID',
                'purchaseDate' => 'purchaseDate',
                'supplierBillNo' => 'supplierBillNo',
                'supplierBillDate' => 'supplierBillDate',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['invPurchaseID', 'desc'],
            'select' => [
                'invPurchaseID',
                'purchaseDate',
                'supplierID',
                'supplierBillNo',
                'supplierBillDate',
                'noOfItems',
                'supplierGrossAmount',
                'supplierLessAmount',
                'supplierAddAmount',
                'supplierNetAmount',
                'departmentID',
                'centerID',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['supplierBillNo'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'invPurchaseID' => ['type' => 'text', 'column' => 'invPurchaseID'],
                'supplierBillNo' => ['type' => 'text', 'column' => 'supplierBillNo'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(InventoryPurchaseHeader $purchase): JsonResponse
    {
        $purchase->load(['details.medicine', 'supplier', 'center', 'department', 'modifiedBy']);

        return response()->json(['purchase' => $purchase]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'purchaseDate' => ['required', 'date'],
            'supplierID' => ['required', 'integer'],
            'supplierBillNo' => ['required', 'string', 'max:20'],
            'supplierBillDate' => ['required', 'date'],
            'centerID' => ['required', 'integer'],
            'departmentID' => ['required', 'integer'],
            'supplierGrossAmount' => ['nullable', 'numeric'],
            'supplierLessAmount' => ['nullable', 'numeric'],
            'supplierAddAmount' => ['nullable', 'numeric'],
            'supplierNetAmount' => ['nullable', 'numeric'],
            'noOfItems' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'details' => ['nullable', 'array'],
            'details.*.medicineID' => ['required_with:details', 'integer'],
            'details.*.pack' => ['nullable', 'string', 'max:20'],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
            'details.*.batchNo' => ['nullable', 'string', 'max:20'],
            'details.*.expiryDate' => ['nullable', 'date'],
            'details.*.mrp' => ['nullable', 'numeric'],
            'details.*.rate' => ['nullable', 'numeric'],
            'details.*.amount' => ['nullable', 'numeric'],
            'details.*.taxPercent' => ['nullable', 'numeric'],
        ]);

        $header = InventoryPurchaseHeader::create([
            'purchaseDate' => $data['purchaseDate'],
            'supplierID' => $data['supplierID'],
            'supplierBillNo' => strtoupper($data['supplierBillNo']),
            'supplierBillDate' => $data['supplierBillDate'],
            'noOfItems' => $data['noOfItems'] ?? (isset($data['details']) ? count($data['details']) : 0),
            'supplierGrossAmount' => $data['supplierGrossAmount'] ?? 0,
            'supplierLessAmount' => $data['supplierLessAmount'] ?? 0,
            'supplierAddAmount' => $data['supplierAddAmount'] ?? 0,
            'supplierNetAmount' => $data['supplierNetAmount'] ?? 0,
            'departmentID' => $data['departmentID'],
            'centerID' => $data['centerID'],
            'status' => $data['status'] ?? InventoryPurchaseHeader::STATUS_DRAFT,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        foreach ($data['details'] ?? [] as $detail) {
            InventoryPurchaseDetail::create([
                'invPurchaseID' => $header->invPurchaseID,
                'medicineID' => $detail['medicineID'],
                'pack' => $detail['pack'] ?? null,
                'quantity' => $detail['quantity'],
                'batchNo' => isset($detail['batchNo']) ? strtoupper($detail['batchNo']) : null,
                'expiryDate' => $detail['expiryDate'] ?? null,
                'mrp' => $detail['mrp'] ?? 0,
                'rate' => $detail['rate'] ?? 0,
                'amount' => $detail['amount'] ?? 0,
                'taxPercent' => $detail['taxPercent'] ?? 0,
                'issuedQty' => 0,
                'inStockQty' => $detail['quantity'],
                'status' => InventoryPurchaseDetail::STATUS_ACTIVE,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
                'modifiedUser' => $request->user()->id,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record('CREATE', 'INVENTORY_PURCHASE', $request->user()->id, 'inventoryPurchase', $header->invPurchaseID, 'Inventory purchase created: '.$header->supplierBillNo);

        $header->refresh();
        $header->load(['details.medicine', 'supplier', 'center', 'department', 'modifiedBy']);

        return response()->json(['purchase' => $header], 201);
    }

    public function update(Request $request, InventoryPurchaseHeader $purchase): JsonResponse
    {
        $data = $request->validate([
            'purchaseDate' => ['required', 'date'],
            'supplierID' => ['required', 'integer'],
            'supplierBillNo' => ['required', 'string', 'max:20'],
            'supplierBillDate' => ['required', 'date'],
            'centerID' => ['required', 'integer'],
            'departmentID' => ['required', 'integer'],
            'supplierGrossAmount' => ['nullable', 'numeric'],
            'supplierLessAmount' => ['nullable', 'numeric'],
            'supplierAddAmount' => ['nullable', 'numeric'],
            'supplierNetAmount' => ['nullable', 'numeric'],
            'noOfItems' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
            'details' => ['nullable', 'array'],
            'details.*.invPurchaseDetailID' => ['nullable', 'integer'],
            'details.*.medicineID' => ['required_with:details', 'integer'],
            'details.*.pack' => ['nullable', 'string', 'max:20'],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
            'details.*.batchNo' => ['nullable', 'string', 'max:20'],
            'details.*.expiryDate' => ['nullable', 'date'],
            'details.*.mrp' => ['nullable', 'numeric'],
            'details.*.rate' => ['nullable', 'numeric'],
            'details.*.amount' => ['nullable', 'numeric'],
            'details.*.taxPercent' => ['nullable', 'numeric'],
        ]);

        $purchase->update([
            'purchaseDate' => $data['purchaseDate'],
            'supplierID' => $data['supplierID'],
            'supplierBillNo' => strtoupper($data['supplierBillNo']),
            'supplierBillDate' => $data['supplierBillDate'],
            'noOfItems' => $data['noOfItems'] ?? $purchase->noOfItems,
            'supplierGrossAmount' => $data['supplierGrossAmount'] ?? $purchase->supplierGrossAmount,
            'supplierLessAmount' => $data['supplierLessAmount'] ?? $purchase->supplierLessAmount,
            'supplierAddAmount' => $data['supplierAddAmount'] ?? $purchase->supplierAddAmount,
            'supplierNetAmount' => $data['supplierNetAmount'] ?? $purchase->supplierNetAmount,
            'departmentID' => $data['departmentID'],
            'centerID' => $data['centerID'],
            'status' => $data['status'] ?? $purchase->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        // Replace details: mark removed ones inactive, upsert the rest
        if (isset($data['details'])) {
            $existingIds = collect($data['details'])->pluck('invPurchaseDetailID')->filter()->all();
            InventoryPurchaseDetail::where('invPurchaseID', $purchase->invPurchaseID)
                ->whereNotIn('invPurchaseDetailID', $existingIds ?: [0])
                ->update(['status' => InventoryPurchaseDetail::STATUS_INACTIVE]);

            foreach ($data['details'] as $detail) {
                if (! empty($detail['invPurchaseDetailID'])) {
                    InventoryPurchaseDetail::where('invPurchaseDetailID', $detail['invPurchaseDetailID'])->update([
                        'medicineID' => $detail['medicineID'],
                        'pack' => $detail['pack'] ?? null,
                        'quantity' => $detail['quantity'],
                        'batchNo' => isset($detail['batchNo']) ? strtoupper($detail['batchNo']) : null,
                        'expiryDate' => $detail['expiryDate'] ?? null,
                        'mrp' => $detail['mrp'] ?? 0,
                        'rate' => $detail['rate'] ?? 0,
                        'amount' => $detail['amount'] ?? 0,
                        'taxPercent' => $detail['taxPercent'] ?? 0,
                        'inStockQty' => $detail['quantity'],
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                } else {
                    InventoryPurchaseDetail::create([
                        'invPurchaseID' => $purchase->invPurchaseID,
                        'medicineID' => $detail['medicineID'],
                        'pack' => $detail['pack'] ?? null,
                        'quantity' => $detail['quantity'],
                        'batchNo' => isset($detail['batchNo']) ? strtoupper($detail['batchNo']) : null,
                        'expiryDate' => $detail['expiryDate'] ?? null,
                        'mrp' => $detail['mrp'] ?? 0,
                        'rate' => $detail['rate'] ?? 0,
                        'amount' => $detail['amount'] ?? 0,
                        'taxPercent' => $detail['taxPercent'] ?? 0,
                        'issuedQty' => 0,
                        'inStockQty' => $detail['quantity'],
                        'status' => InventoryPurchaseDetail::STATUS_ACTIVE,
                        'createdUser' => $request->user()->id,
                        'createdDateTime' => now(),
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                }
            }
        }

        ActivityLogger::record('UPDATE', 'INVENTORY_PURCHASE', $request->user()->id, 'inventoryPurchase', $purchase->invPurchaseID, 'Inventory purchase updated: '.$purchase->supplierBillNo);

        $purchase->refresh();
        $purchase->load(['details.medicine', 'supplier', 'center', 'department', 'modifiedBy']);

        return response()->json(['purchase' => $purchase]);
    }

    public function destroy(InventoryPurchaseHeader $purchase): JsonResponse
    {
        ActivityLogger::record('DELETE', 'INVENTORY_PURCHASE', request()->user()->id, 'inventoryPurchase', $purchase->invPurchaseID, 'Inventory purchase soft-deleted: '.$purchase->supplierBillNo);

        $purchase->update([
            'status' => InventoryPurchaseHeader::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        InventoryPurchaseDetail::where('invPurchaseID', $purchase->invPurchaseID)->update([
            'status' => InventoryPurchaseDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Inventory purchase deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryRequestDetail;
use App\Models\InventoryRequestHeader;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = InventoryRequestHeader::query()
            ->where('status', '!=', InventoryRequestHeader::STATUS_DELETED)
            ->with(['center' => fn ($q) => $q->select('CenterID', 'CenterName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details')
            ->withSum('details', 'quantity');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'invRequestID',
            'sortColumns' => [
                'invRequestID' => 'invRequestID',
                'requestDate' => 'requestDate',
                'centerID' => 'centerID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['invRequestID', 'desc'],
            'select' => [
                'invRequestID',
                'requestDate',
                'centerID',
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
                'invRequestID' => ['type' => 'text', 'column' => 'invRequestID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(InventoryRequestHeader $inventoryRequest): JsonResponse
    {
        $inventoryRequest->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['request' => $inventoryRequest]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'requestDate' => ['required', 'date'],
            'centerID' => ['required', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'details' => ['nullable', 'array'],
            'details.*.medicineID' => ['required_with:details', 'integer'],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
        ]);

        $header = InventoryRequestHeader::create([
            'requestDate' => $data['requestDate'],
            'centerID' => $data['centerID'],
            'status' => $data['status'] ?? InventoryRequestHeader::STATUS_DRAFT,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        foreach ($data['details'] ?? [] as $detail) {
            InventoryRequestDetail::create([
                'invRequestID' => $header->invRequestID,
                'medicineID' => $detail['medicineID'],
                'quantity' => $detail['quantity'],
                'issuedQty' => 0,
                'pendingQty' => $detail['quantity'],
                'status' => InventoryRequestDetail::STATUS_ACTIVE,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
                'modifiedUser' => $request->user()->id,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record('CREATE', 'INVENTORY_REQUEST', $request->user()->id, 'inventoryRequest', $header->invRequestID, 'Inventory request created.');

        $header->refresh();
        $header->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['request' => $header], 201);
    }

    public function update(Request $request, InventoryRequestHeader $inventoryRequest): JsonResponse
    {
        $data = $request->validate([
            'requestDate' => ['required', 'date'],
            'centerID' => ['required', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
            'details' => ['nullable', 'array'],
            'details.*.invRequestDetailID' => ['nullable', 'integer'],
            'details.*.medicineID' => ['required_with:details', 'integer'],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
        ]);

        $inventoryRequest->update([
            'requestDate' => $data['requestDate'],
            'centerID' => $data['centerID'],
            'status' => $data['status'] ?? $inventoryRequest->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        if (isset($data['details'])) {
            $existingIds = collect($data['details'])->pluck('invRequestDetailID')->filter()->all();
            InventoryRequestDetail::where('invRequestID', $inventoryRequest->invRequestID)
                ->whereNotIn('invRequestDetailID', $existingIds ?: [0])
                ->update(['status' => InventoryRequestDetail::STATUS_INACTIVE]);

            foreach ($data['details'] as $detail) {
                if (! empty($detail['invRequestDetailID'])) {
                    InventoryRequestDetail::where('invRequestDetailID', $detail['invRequestDetailID'])->update([
                        'medicineID' => $detail['medicineID'],
                        'quantity' => $detail['quantity'],
                        'pendingQty' => $detail['quantity'],
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                } else {
                    InventoryRequestDetail::create([
                        'invRequestID' => $inventoryRequest->invRequestID,
                        'medicineID' => $detail['medicineID'],
                        'quantity' => $detail['quantity'],
                        'issuedQty' => 0,
                        'pendingQty' => $detail['quantity'],
                        'status' => InventoryRequestDetail::STATUS_ACTIVE,
                        'createdUser' => $request->user()->id,
                        'createdDateTime' => now(),
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                }
            }
        }

        ActivityLogger::record('UPDATE', 'INVENTORY_REQUEST', $request->user()->id, 'inventoryRequest', $inventoryRequest->invRequestID, 'Inventory request updated.');

        $inventoryRequest->refresh();
        $inventoryRequest->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['request' => $inventoryRequest]);
    }

    public function destroy(InventoryRequestHeader $inventoryRequest): JsonResponse
    {
        ActivityLogger::record('DELETE', 'INVENTORY_REQUEST', request()->user()->id, 'inventoryRequest', $inventoryRequest->invRequestID, 'Inventory request soft-deleted.');

        $inventoryRequest->update([
            'status' => InventoryRequestHeader::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        InventoryRequestDetail::where('invRequestID', $inventoryRequest->invRequestID)->update([
            'status' => InventoryRequestDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Inventory request deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryReturnDetail;
use App\Models\InventoryReturnHeader;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryReturnController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = InventoryReturnHeader::query()
            ->where('status', '!=', InventoryReturnHeader::STATUS_DELETED)
            ->with(['center' => fn ($q) => $q->select('CenterID', 'CenterName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details')
            ->withSum('details', 'quantity');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'invReturnID',
            'sortColumns' => [
                'invReturnID' => 'invReturnID',
                'returnDate' => 'returnDate',
                'centerID' => 'centerID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['invReturnID', 'desc'],
            'select' => [
                'invReturnID',
                'returnDate',
                'centerID',
                'returnNo',
                'returnReason',
                'remarks',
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
                'invReturnID' => ['type' => 'text', 'column' => 'invReturnID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(InventoryReturnHeader $inventoryReturn): JsonResponse
    {
        $inventoryReturn->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['return' => $inventoryReturn]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'returnDate' => ['required', 'date'],
            'centerID' => ['required', 'integer'],
            'returnNo' => ['nullable', 'string', 'max:30'],
            'returnReason' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'details' => ['nullable', 'array'],
            'details.*.medicineID' => ['required_with:details', 'integer'],
            'details.*.batchNo' => ['nullable', 'string', 'max:20'],
            'details.*.expiryDate' => ['nullable', 'date'],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
        ]);

        $header = InventoryReturnHeader::create([
            'returnDate' => $data['returnDate'],
            'centerID' => $data['centerID'],
            'returnNo' => $data['returnNo'] ?? '',
            'returnReason' => $data['returnReason'] ?? '',
            'remarks' => $data['remarks'] ?? null,
            'status' => $data['status'] ?? InventoryReturnHeader::STATUS_DRAFT,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        foreach ($data['details'] ?? [] as $detail) {
            InventoryReturnDetail::create([
                'invReturnID' => $header->invReturnID,
                'medicineID' => $detail['medicineID'],
                'batchNo' => $detail['batchNo'] ?? '',
                'expiryDate' => $detail['expiryDate'] ?? null,
                'quantity' => $detail['quantity'],
                'status' => InventoryReturnDetail::STATUS_ACTIVE,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
                'modifiedUser' => $request->user()->id,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record('CREATE', 'INVENTORY_RETURN', $request->user()->id, 'inventoryReturn', $header->invReturnID, 'Inventory return created.');

        $header->refresh();
        $header->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['return' => $header], 201);
    }

    public function destroy(InventoryReturnHeader $inventoryReturn): JsonResponse
    {
        ActivityLogger::record('DELETE', 'INVENTORY_RETURN', request()->user()->id, 'inventoryReturn', $inventoryReturn->invReturnID, 'Inventory return soft-deleted.');

        $inventoryReturn->update([
            'status' => InventoryReturnHeader::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Inventory return deleted.']);
    }
}

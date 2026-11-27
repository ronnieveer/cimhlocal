<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ItemMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = ItemMaster::query()
            ->where('status', '!=', ItemMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'itemCategory' => fn ($q) => $q->select('itemCategoryID', 'itemCategoryName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'itemID',
            'sortColumns' => [
                'itemID' => 'itemID',
                'itemName' => 'itemName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['itemID', 'desc'],
            'select' => [
                'itemID',
                'itemCategoryID',
                'itemName',
                'quantity',
                'rate',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['itemName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'itemID' => ['type' => 'text', 'column' => 'itemID'],
                'itemName' => ['type' => 'text', 'column' => 'itemName'],
                'itemCategoryID' => ['type' => 'exact', 'column' => 'itemCategoryID'],
                'quantity' => ['type' => 'number', 'column' => 'quantity'],
                'rate' => ['type' => 'number', 'column' => 'rate'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(ItemMaster $item): JsonResponse
    {
        return response()->json(['item' => $item->load('itemCategory')]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'itemCategoryID' => ['nullable', 'integer', 'exists:itemcategory_master,itemCategoryID'],
            'itemName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9 ]+$/', 'unique:item_master,itemName'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $item = ItemMaster::create($data + [
            'quantity' => $data['quantity'] ?? 0,
            'rate' => $data['rate'] ?? 0,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'ITEM_MASTER', $request->user()->id, 'item', $item->itemID, 'Item created: '.$item->itemName);

        $item->refresh();

        return response()->json(['item' => $item->load('itemCategory')], 201);
    }

    public function update(Request $request, ItemMaster $item): JsonResponse
    {
        $data = $request->validate([
            'itemCategoryID' => ['nullable', 'integer', 'exists:itemcategory_master,itemCategoryID'],
            'itemName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9 ]+$/', 'unique:item_master,itemName,'.$item->itemID.',itemID'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $item,
            [
                'itemCategoryID' => $data['itemCategoryID'] ?? $item->itemCategoryID,
                'itemName' => $data['itemName'],
                'quantity' => $data['quantity'] ?? $item->quantity,
                'rate' => $data['rate'] ?? $item->rate,
                'status' => $data['status'] ?? $item->status,
            ],
            ['itemCategoryID', 'itemName', 'quantity', 'rate', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'item' => $item->fresh()->load('itemCategory'),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'item' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'ITEM_MASTER',
            $request->user()->id,
            'item',
            $item->itemID,
            'Item updated: '.$item->itemName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['item' => $result['record']]);
    }

    public function destroy(Request $request, ItemMaster $item): JsonResponse
    {
        ActivityLogger::record('DELETE', 'ITEM_MASTER', $request->user()->id, 'item', $item->itemID, 'Item soft-deleted: '.$item->itemName);

        $item->update([
            'status' => ItemMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Item deleted.']);
    }
}

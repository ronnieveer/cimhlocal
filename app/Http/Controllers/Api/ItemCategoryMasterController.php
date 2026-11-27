<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ItemCategoryMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ItemCategoryMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = ItemCategoryMaster::query()
            ->where('status', '!=', ItemCategoryMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'itemCategoryID',
            'sortColumns' => [
                'itemCategoryID' => 'itemCategoryID',
                'itemCategoryName' => 'itemCategoryName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['itemCategoryID', 'desc'],
            'select' => [
                'itemCategoryID',
                'itemCategoryName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['itemCategoryName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'itemCategoryID' => ['type' => 'text', 'column' => 'itemCategoryID'],
                'itemCategoryName' => ['type' => 'text', 'column' => 'itemCategoryName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(ItemCategoryMaster $itemcategory): JsonResponse
    {
        return response()->json(['itemcategory' => $itemcategory]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'itemCategoryName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:itemcategory_master,itemCategoryName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $itemcategory = ItemCategoryMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'ITEMCATEGORY_MASTER', $request->user()->id, 'itemcategory', $itemcategory->itemCategoryID, 'Item category created: '.$itemcategory->itemCategoryName);

        $itemcategory->refresh();

        return response()->json(['itemcategory' => $itemcategory], 201);
    }

    public function update(Request $request, ItemCategoryMaster $itemcategory): JsonResponse
    {
        $data = $request->validate([
            'itemCategoryName' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z ]+$/', 'unique:itemcategory_master,itemCategoryName,'.$itemcategory->itemCategoryID.',itemCategoryID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $itemcategory,
            [
                'itemCategoryName' => $data['itemCategoryName'],
                'status' => $data['status'] ?? $itemcategory->status,
            ],
            ['itemCategoryName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'itemcategory' => $itemcategory->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'itemcategory' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'ITEMCATEGORY_MASTER',
            $request->user()->id,
            'itemcategory',
            $itemcategory->itemCategoryID,
            'Item category updated: '.$itemcategory->itemCategoryName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['itemcategory' => $result['record']]);
    }

    public function destroy(Request $request, ItemCategoryMaster $itemcategory): JsonResponse
    {
        ActivityLogger::record('DELETE', 'ITEMCATEGORY_MASTER', $request->user()->id, 'itemcategory', $itemcategory->itemCategoryID, 'Item category soft-deleted: '.$itemcategory->itemCategoryName);

        $itemcategory->update([
            'status' => ItemCategoryMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Item category deleted.']);
    }
}

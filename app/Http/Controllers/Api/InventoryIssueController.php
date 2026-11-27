<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryIssueDetail;
use App\Models\InventoryIssueHeader;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryIssueController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = InventoryIssueHeader::query()
            ->where('status', '!=', InventoryIssueHeader::STATUS_DELETED)
            ->with(['center' => fn ($q) => $q->select('CenterID', 'CenterName'), 'modifiedBy' => fn ($q) => $q->select('id', 'user_name')])
            ->withCount('details')
            ->withSum('details', 'quantity');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'invIssueID',
            'sortColumns' => [
                'invIssueID' => 'invIssueID',
                'issueDate' => 'issueDate',
                'invRequestID' => 'invRequestID',
                'centerID' => 'centerID',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['invIssueID', 'desc'],
            'select' => [
                'invIssueID',
                'issueDate',
                'invRequestID',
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
                'invIssueID' => ['type' => 'text', 'column' => 'invIssueID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(InventoryIssueHeader $issue): JsonResponse
    {
        $issue->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['issue' => $issue]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'issueDate' => ['required', 'date'],
            'invRequestID' => ['nullable', 'integer'],
            'centerID' => ['required', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'details' => ['nullable', 'array'],
            'details.*.medicineID' => ['required_with:details', 'integer'],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
        ]);

        $header = InventoryIssueHeader::create([
            'issueDate' => $data['issueDate'],
            'invRequestID' => $data['invRequestID'] ?? null,
            'centerID' => $data['centerID'],
            'status' => $data['status'] ?? InventoryIssueHeader::STATUS_COMPLETE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        foreach ($data['details'] ?? [] as $detail) {
            InventoryIssueDetail::create([
                'invIssueID' => $header->invIssueID,
                'medicineID' => $detail['medicineID'],
                'quantity' => $detail['quantity'],
                'status' => InventoryIssueDetail::STATUS_ACTIVE,
                'createdUser' => $request->user()->id,
                'createdDateTime' => now(),
                'modifiedUser' => $request->user()->id,
                'modifiedDateTime' => now(),
            ]);
        }

        ActivityLogger::record('CREATE', 'INVENTORY_ISSUE', $request->user()->id, 'inventoryIssue', $header->invIssueID, 'Inventory issue created.');

        $header->refresh();
        $header->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['issue' => $header], 201);
    }

    public function update(Request $request, InventoryIssueHeader $issue): JsonResponse
    {
        $data = $request->validate([
            'issueDate' => ['required', 'date'],
            'invRequestID' => ['nullable', 'integer'],
            'centerID' => ['required', 'integer'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
            'details' => ['nullable', 'array'],
            'details.*.invIssueDetailID' => ['nullable', 'integer'],
            'details.*.medicineID' => ['required_with:details', 'integer'],
            'details.*.quantity' => ['required_with:details', 'integer', 'min:1'],
        ]);

        $issue->update([
            'issueDate' => $data['issueDate'],
            'invRequestID' => $data['invRequestID'] ?? $issue->invRequestID,
            'centerID' => $data['centerID'],
            'status' => $data['status'] ?? $issue->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        if (isset($data['details'])) {
            $existingIds = collect($data['details'])->pluck('invIssueDetailID')->filter()->all();
            InventoryIssueDetail::where('invIssueID', $issue->invIssueID)
                ->whereNotIn('invIssueDetailID', $existingIds ?: [0])
                ->update(['status' => InventoryIssueDetail::STATUS_INACTIVE]);

            foreach ($data['details'] as $detail) {
                if (! empty($detail['invIssueDetailID'])) {
                    InventoryIssueDetail::where('invIssueDetailID', $detail['invIssueDetailID'])->update([
                        'medicineID' => $detail['medicineID'],
                        'quantity' => $detail['quantity'],
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                } else {
                    InventoryIssueDetail::create([
                        'invIssueID' => $issue->invIssueID,
                        'medicineID' => $detail['medicineID'],
                        'quantity' => $detail['quantity'],
                        'status' => InventoryIssueDetail::STATUS_ACTIVE,
                        'createdUser' => $request->user()->id,
                        'createdDateTime' => now(),
                        'modifiedUser' => $request->user()->id,
                        'modifiedDateTime' => now(),
                    ]);
                }
            }
        }

        ActivityLogger::record('UPDATE', 'INVENTORY_ISSUE', $request->user()->id, 'inventoryIssue', $issue->invIssueID, 'Inventory issue updated.');

        $issue->refresh();
        $issue->load(['details.medicine', 'center', 'modifiedBy']);

        return response()->json(['issue' => $issue]);
    }

    public function destroy(InventoryIssueHeader $issue): JsonResponse
    {
        ActivityLogger::record('DELETE', 'INVENTORY_ISSUE', request()->user()->id, 'inventoryIssue', $issue->invIssueID, 'Inventory issue soft-deleted.');

        $issue->update([
            'status' => InventoryIssueHeader::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        InventoryIssueDetail::where('invIssueID', $issue->invIssueID)->update([
            'status' => InventoryIssueDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Inventory issue deleted.']);
    }
}

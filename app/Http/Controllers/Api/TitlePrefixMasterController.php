<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TitlePrefixMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TitlePrefixMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = TitlePrefixMaster::query()
            ->where('status', '!=', TitlePrefixMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'titleID',
            'sortColumns' => [
                'titleID' => 'titleID',
                'titleName' => 'titleName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['titleID', 'desc'],
            'select' => [
                'titleID',
                'titleName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['titleName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'titleID' => ['type' => 'text', 'column' => 'titleID'],
                'titleName' => ['type' => 'text', 'column' => 'titleName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(TitlePrefixMaster $titleprefix): JsonResponse
    {
        return response()->json(['titlePrefix' => $titleprefix]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'titleName' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z. ]+$/', 'unique:titleprefix_master,titleName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $titleprefix = TitlePrefixMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'TITLEPREFIX_MASTER', $request->user()->id, 'titlePrefix', $titleprefix->titleID, 'Title Prefix created: '.$titleprefix->titleName);

        $titleprefix->refresh();

        return response()->json(['titlePrefix' => $titleprefix], 201);
    }

    public function update(Request $request, TitlePrefixMaster $titleprefix): JsonResponse
    {
        $data = $request->validate([
            'titleName' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z. ]+$/', 'unique:titleprefix_master,titleName,'.$titleprefix->titleID.',titleID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $titleprefix,
            [
                'titleName' => $data['titleName'],
                'status' => $data['status'] ?? $titleprefix->status,
            ],
            ['titleName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'titlePrefix' => $titleprefix->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'titlePrefix' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'TITLEPREFIX_MASTER',
            $request->user()->id,
            'titlePrefix',
            $titleprefix->titleID,
            'Title Prefix updated: '.$titleprefix->titleName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['titlePrefix' => $result['record']]);
    }

    public function destroy(Request $request, TitlePrefixMaster $titleprefix): JsonResponse
    {
        ActivityLogger::record('DELETE', 'TITLEPREFIX_MASTER', $request->user()->id, 'titlePrefix', $titleprefix->titleID, 'Title Prefix soft-deleted: '.$titleprefix->titleName);

        $titleprefix->update([
            'status' => TitlePrefixMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Title Prefix deleted.']);
    }
}

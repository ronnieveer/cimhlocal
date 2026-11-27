<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DocTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = DocTypeMaster::query()
            ->where('status', '!=', DocTypeMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'docTypeID',
            'sortColumns' => [
                'docTypeID' => 'docTypeID',
                'docTypeName' => 'docTypeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['docTypeID', 'desc'],
            'select' => [
                'docTypeID',
                'docTypeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['docTypeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'docTypeID' => ['type' => 'text', 'column' => 'docTypeID'],
                'docTypeName' => ['type' => 'text', 'column' => 'docTypeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(DocTypeMaster $doctype): JsonResponse
    {
        return response()->json(['docType' => $doctype]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'docTypeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:doctype_master,docTypeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $doctype = DocTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'DOCTYPE_MASTER', $request->user()->id, 'docType', $doctype->docTypeID, 'Document Type created: '.$doctype->docTypeName);

        $doctype->refresh();

        return response()->json(['docType' => $doctype], 201);
    }

    public function update(Request $request, DocTypeMaster $doctype): JsonResponse
    {
        $data = $request->validate([
            'docTypeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:doctype_master,docTypeName,'.$doctype->docTypeID.',docTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $doctype,
            [
                'docTypeName' => $data['docTypeName'],
                'status' => $data['status'] ?? $doctype->status,
            ],
            ['docTypeName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'docType' => $doctype->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'docType' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'DOCTYPE_MASTER',
            $request->user()->id,
            'docType',
            $doctype->docTypeID,
            'Document Type updated: '.$doctype->docTypeName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['docType' => $result['record']]);
    }

    public function destroy(Request $request, DocTypeMaster $doctype): JsonResponse
    {
        ActivityLogger::record('DELETE', 'DOCTYPE_MASTER', $request->user()->id, 'docType', $doctype->docTypeID, 'Document Type soft-deleted: '.$doctype->docTypeName);

        $doctype->update([
            'status' => DocTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Document Type deleted.']);
    }
}

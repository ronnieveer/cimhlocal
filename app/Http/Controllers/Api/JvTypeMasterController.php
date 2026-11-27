<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JvTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JvTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = JvTypeMaster::query()
            ->where('status', '!=', JvTypeMaster::STATUS_DELETED)
            ->with(['modifiedBy' => fn ($q) => $q->select('id', 'user_name')]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'jvTypeID',
            'sortColumns' => [
                'jvTypeID' => 'jvTypeID',
                'jvTypeName' => 'jvTypeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['jvTypeName', 'asc'],
            'select' => [
                'jvTypeID',
                'jvTypeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['jvTypeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'jvTypeID' => ['type' => 'text', 'column' => 'jvTypeID'],
                'jvTypeName' => ['type' => 'text', 'column' => 'jvTypeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(JvTypeMaster $type): JsonResponse
    {
        return response()->json(['type' => $type]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jvTypeName' => ['required', 'string', 'max:60', 'unique:jvtype_master,jvTypeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $type = JvTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'JV_TYPE_MASTER', $request->user()->id, 'jvType', $type->jvTypeID, 'JV type created: '.$type->jvTypeName);

        $type->refresh();

        return response()->json(['type' => $type], 201);
    }

    public function update(Request $request, JvTypeMaster $type): JsonResponse
    {
        $data = $request->validate([
            'jvTypeName' => ['required', 'string', 'max:60', 'unique:jvtype_master,jvTypeName,'.$type->jvTypeID.',jvTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $type->update([
            'jvTypeName' => $data['jvTypeName'],
            'status' => $data['status'] ?? $type->status,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'JV_TYPE_MASTER', $request->user()->id, 'jvType', $type->jvTypeID, 'JV type updated: '.$type->jvTypeName);

        return response()->json(['type' => $type->fresh()]);
    }

    public function destroy(JvTypeMaster $type): JsonResponse
    {
        ActivityLogger::record('DELETE', 'JV_TYPE_MASTER', request()->user()->id, 'jvType', $type->jvTypeID, 'JV type soft-deleted: '.$type->jvTypeName);

        $type->update([
            'status' => JvTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'JV type deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EducationTypeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationTypeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = EducationTypeMaster::query()
            ->where('status', '!=', EducationTypeMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'educationTypeID',
            'sortColumns' => [
                'educationTypeID' => 'educationTypeID',
                'educationTypeName' => 'educationTypeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['educationTypeID', 'desc'],
            'select' => [
                'educationTypeID',
                'educationTypeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['educationTypeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'educationTypeID' => ['type' => 'text', 'column' => 'educationTypeID'],
                'educationTypeName' => ['type' => 'text', 'column' => 'educationTypeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(EducationTypeMaster $educationtype): JsonResponse
    {
        return response()->json(['educationType' => $educationtype]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'educationTypeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:educationtype_master,educationTypeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $educationtype = EducationTypeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EDUCATIONTYPE_MASTER', $request->user()->id, 'educationType', $educationtype->educationTypeID, 'Education Type created: '.$educationtype->educationTypeName);

        $educationtype->refresh();

        return response()->json(['educationType' => $educationtype], 201);
    }

    public function update(Request $request, EducationTypeMaster $educationtype): JsonResponse
    {
        $data = $request->validate([
            'educationTypeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:educationtype_master,educationTypeName,'.$educationtype->educationTypeID.',educationTypeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $educationtype,
            [
                'educationTypeName' => $data['educationTypeName'],
                'status' => $data['status'] ?? $educationtype->status,
            ],
            ['educationTypeName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'educationType' => $educationtype->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'educationType' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EDUCATIONTYPE_MASTER',
            $request->user()->id,
            'educationType',
            $educationtype->educationTypeID,
            'Education Type updated: '.$educationtype->educationTypeName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['educationType' => $result['record']]);
    }

    public function destroy(Request $request, EducationTypeMaster $educationtype): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EDUCATIONTYPE_MASTER', $request->user()->id, 'educationType', $educationtype->educationTypeID, 'Education Type soft-deleted: '.$educationtype->educationTypeName);

        $educationtype->update([
            'status' => EducationTypeMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Education Type deleted.']);
    }
}

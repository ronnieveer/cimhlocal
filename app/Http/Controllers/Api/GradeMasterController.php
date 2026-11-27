<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GradeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GradeMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = GradeMaster::query()
            ->where('status', '!=', GradeMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'gradeID',
            'sortColumns' => [
                'gradeID' => 'gradeID',
                'gradeName' => 'gradeName',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['gradeID', 'desc'],
            'select' => [
                'gradeID',
                'gradeName',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['gradeName'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'gradeID' => ['type' => 'text', 'column' => 'gradeID'],
                'gradeName' => ['type' => 'text', 'column' => 'gradeName'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(GradeMaster $grade): JsonResponse
    {
        return response()->json(['grade' => $grade]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'gradeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:grade_master,gradeName'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $grade = GradeMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'GRADE_MASTER', $request->user()->id, 'grade', $grade->gradeID, 'Grade created: '.$grade->gradeName);

        $grade->refresh();

        return response()->json(['grade' => $grade], 201);
    }

    public function update(Request $request, GradeMaster $grade): JsonResponse
    {
        $data = $request->validate([
            'gradeName' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z ]+$/', 'unique:grade_master,gradeName,'.$grade->gradeID.',gradeID'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $grade,
            [
                'gradeName' => $data['gradeName'],
                'status' => $data['status'] ?? $grade->status,
            ],
            ['gradeName', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'grade' => $grade->fresh(),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'grade' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'GRADE_MASTER',
            $request->user()->id,
            'grade',
            $grade->gradeID,
            'Grade updated: '.$grade->gradeName,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['grade' => $result['record']]);
    }

    public function destroy(Request $request, GradeMaster $grade): JsonResponse
    {
        ActivityLogger::record('DELETE', 'GRADE_MASTER', $request->user()->id, 'grade', $grade->gradeID, 'Grade soft-deleted: '.$grade->gradeName);

        $grade->update([
            'status' => GradeMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Grade deleted.']);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GradeMaster;
use App\Models\SalaryMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryMasterController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = SalaryMaster::query()
            ->where('status', '!=', SalaryMaster::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'grade' => fn ($q) => $q->select('gradeID', 'gradeName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'salaryMasterID',
            'sortColumns' => [
                'salaryMasterID' => 'salaryMasterID',
                'gradeID' => 'gradeID',
                'basicSalAmt' => 'basicSalAmt',
                'DA' => 'DA',
                'CONV' => 'CONV',
                'totalSalAmt' => 'totalSalAmt',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['salaryMasterID', 'desc'],
            'select' => [
                'salaryMasterID',
                'gradeID',
                'basicSalAmt',
                'DA',
                'CONV',
                'PF',
                'PT',
                'totalSalAmt',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['gradeID'],
            'filters' => CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'salaryMasterID' => ['type' => 'text', 'column' => 'salaryMasterID'],
                'gradeID' => ['type' => 'exact', 'column' => 'gradeID'],
                'basicSalAmt' => ['type' => 'number', 'column' => 'basicSalAmt'],
                'DA' => ['type' => 'number', 'column' => 'DA'],
                'CONV' => ['type' => 'number', 'column' => 'CONV'],
                'PF' => ['type' => 'exact', 'column' => 'PF'],
                'PT' => ['type' => 'exact', 'column' => 'PT'],
                'totalSalAmt' => ['type' => 'number', 'column' => 'totalSalAmt'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(SalaryMaster $salary): JsonResponse
    {
        return response()->json(['salary' => $salary->load(['grade'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'gradeID' => ['required', 'integer', 'exists:grade_master,gradeID'],
            'basicSalAmt' => ['required', 'numeric', 'min:0'],
            'DA' => ['nullable', 'numeric', 'min:0'],
            'CONV' => ['nullable', 'numeric', 'min:0'],
            'PF' => ['nullable', 'integer', 'in:0,1'],
            'PT' => ['nullable', 'integer', 'in:0,1'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $salary = SalaryMaster::create($data + [
            'DA' => $data['DA'] ?? 0,
            'CONV' => $data['CONV'] ?? 0,
            'PF' => $data['PF'] ?? 0,
            'PT' => $data['PT'] ?? 0,
            'totalSalAmt' => self::computeTotal($data['basicSalAmt'], $data['DA'] ?? 0, $data['CONV'] ?? 0),
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'SALARY_MASTER', $request->user()->id, 'salary', $salary->salaryMasterID, 'Salary created for grade '.$salary->gradeID);

        $salary->refresh();

        return response()->json(['salary' => $salary->load(['grade'])], 201);
    }

    public function update(Request $request, SalaryMaster $salary): JsonResponse
    {
        $data = $request->validate([
            'gradeID' => ['required', 'integer', 'exists:grade_master,gradeID'],
            'basicSalAmt' => ['required', 'numeric', 'min:0'],
            'DA' => ['nullable', 'numeric', 'min:0'],
            'CONV' => ['nullable', 'numeric', 'min:0'],
            'PF' => ['nullable', 'integer', 'in:0,1'],
            'PT' => ['nullable', 'integer', 'in:0,1'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $salary,
            [
                'gradeID' => $data['gradeID'],
                'basicSalAmt' => $data['basicSalAmt'],
                'DA' => $data['DA'] ?? $salary->DA,
                'CONV' => $data['CONV'] ?? $salary->CONV,
                'PF' => $data['PF'] ?? $salary->PF,
                'PT' => $data['PT'] ?? $salary->PT,
                'totalSalAmt' => self::computeTotal($data['basicSalAmt'], $data['DA'] ?? $salary->DA, $data['CONV'] ?? $salary->CONV),
                'status' => $data['status'] ?? $salary->status,
            ],
            ['gradeID', 'basicSalAmt', 'DA', 'CONV', 'PF', 'PT', 'totalSalAmt', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'salary' => $salary->fresh()->load(['grade']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'salary' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'SALARY_MASTER',
            $request->user()->id,
            'salary',
            $salary->salaryMasterID,
            'Salary updated for grade '.$salary->gradeID,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['salary' => $result['record']->load(['grade'])]);
    }

    public function destroy(Request $request, SalaryMaster $salary): JsonResponse
    {
        ActivityLogger::record('DELETE', 'SALARY_MASTER', $request->user()->id, 'salary', $salary->salaryMasterID, 'Salary soft-deleted for grade '.$salary->gradeID);

        $salary->update([
            'status' => SalaryMaster::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Salary deleted.']);
    }

    /**
     * Dropdown options for the salary form (grades) gated only by read access
     * on the salary master itself.
     */
    public function dependencies(): JsonResponse
    {
        $grades = GradeMaster::query()
            ->where('status', GradeMaster::STATUS_ACTIVE)
            ->orderBy('gradeName')
            ->get(['gradeID', 'gradeName', 'status']);

        return response()->json(['grades' => $grades]);
    }

    private static function computeTotal(float|int|string $basic, float|int|string $da, float|int|string $conv): float
    {
        return round((float) $basic + (float) $da + (float) $conv, 2);
    }
}

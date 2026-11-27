<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmpMaster;
use App\Models\EmpSalaryRemark;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryRemarksController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = EmpSalaryRemark::query()
            ->where('status', '!=', EmpSalaryRemark::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'empSalRemarksID',
            'sortColumns' => [
                'empSalRemarksID' => 'empSalRemarksID',
                'empID' => 'empID',
                'date' => 'date',
                'month' => 'month',
                'year' => 'year',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['empSalRemarksID', 'desc'],
            'select' => [
                'empSalRemarksID',
                'empID',
                'date',
                'month',
                'year',
                'remarks',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empID', 'month', 'year'],
            'filters' => [
                'status' => fn ($q, $value) => $q->where('status', (int) $value),
            ],
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(EmpSalaryRemark $salaryRemark): JsonResponse
    {
        return response()->json(['salaryRemark' => $salaryRemark->load(['employee'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'date' => ['nullable', 'date'],
            'month' => ['required', 'string', 'digits_between:1,2'],
            'year' => ['required', 'string', 'digits:4'],
            'remarks' => ['required', 'string', 'max:150'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $salaryRemark = EmpSalaryRemark::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_SALARY_REMARKS', $request->user()->id, 'emp_salary_remarks', $salaryRemark->empSalRemarksID, 'Salary remark created for employee '.$salaryRemark->empID);

        $salaryRemark->refresh();

        return response()->json(['salaryRemark' => $salaryRemark->load(['employee'])], 201);
    }

    public function update(Request $request, EmpSalaryRemark $salaryRemark): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'date' => ['nullable', 'date'],
            'month' => ['required', 'string', 'digits_between:1,2'],
            'year' => ['required', 'string', 'digits:4'],
            'remarks' => ['required', 'string', 'max:150'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $salaryRemark,
            [
                'empID' => $data['empID'],
                'date' => $data['date'] ?? $salaryRemark->date,
                'month' => $data['month'],
                'year' => $data['year'],
                'remarks' => $data['remarks'],
                'status' => $data['status'] ?? $salaryRemark->status,
            ],
            ['empID', 'date', 'month', 'year', 'remarks', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'salaryRemark' => $salaryRemark->fresh()->load(['employee']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'salaryRemark' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_SALARY_REMARKS',
            $request->user()->id,
            'emp_salary_remarks',
            $salaryRemark->empSalRemarksID,
            'Salary remark updated for employee '.$salaryRemark->empID,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['salaryRemark' => $result['record']->load(['employee'])]);
    }

    public function destroy(Request $request, EmpSalaryRemark $salaryRemark): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_SALARY_REMARKS', $request->user()->id, 'emp_salary_remarks', $salaryRemark->empSalRemarksID, 'Salary remark soft-deleted for employee '.$salaryRemark->empID);

        $salaryRemark->update([
            'status' => EmpSalaryRemark::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Salary remark deleted.']);
    }

    public function dependencies(): JsonResponse
    {
        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->orderBy('empFirstName')
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName', 'status']);

        return response()->json(['employees' => $employees]);
    }
}

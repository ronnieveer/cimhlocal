<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\EmpMaster;
use App\Models\EmpSalary;
use App\Models\GradeMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalaryEmpSalaryController extends Controller
{
    /**
     * List filters.
     *
     * The salary master has no centre column of its own, so centre is resolved
     * through the employee's own work posting. effectiveFrom is still recorded
     * and edited, it just has no filter on the list.
     *
     * @return array<string, callable>
     */
    private function filterDefinitions(): array
    {
        return [
            'status' => fn ($q, $value) => $q->where('status', (int) $value),
            'centerid' => function ($q, $value) {
                $ids = array_values(array_filter(array_map('intval', (array) $value)));

                if ($ids === []) {
                    return;
                }

                $q->whereIn('empID', function ($sub) use ($ids) {
                    $sub->select('empID')->from('emp_work_details')->whereIn('centerID', $ids);
                });
            },
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $builder = EmpSalary::query()
            ->where('status', '!=', EmpSalary::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
                'grade' => fn ($q) => $q->select('gradeID', 'gradeName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'empSalMasterID',
            'sortColumns' => [
                'empSalMasterID' => 'empSalMasterID',
                'empID' => 'empID',
                'gradeID' => 'gradeID',
                'basicSalAmt' => 'basicSalAmt',
                'totalSalAmt' => 'totalSalAmt',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['empSalMasterID', 'desc'],
            'select' => [
                'empSalMasterID',
                'empID',
                'gradeID',
                'basicSalAmt',
                'DA',
                'CONV',
                'PF',
                'PT',
                'ESI',
                'cut25',
                'LWF',
                'totalSalAmt',
                'salaryMode',
                'effectiveFrom',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empID', 'gradeID'],
            'filters' => $this->filterDefinitions(),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(EmpSalary $empSalary): JsonResponse
    {
        return response()->json(['empSalary' => $empSalary->load(['employee', 'grade'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'gradeID' => ['required', 'integer', 'exists:grade_master,gradeID'],
            'basicSalAmt' => ['required', 'numeric', 'min:0'],
            'DA' => ['nullable', 'numeric', 'min:0'],
            'CONV' => ['nullable', 'numeric', 'min:0'],
            'PF' => ['nullable', 'integer', 'in:0,1'],
            'PT' => ['nullable', 'integer', 'in:0,1'],
            'ESI' => ['nullable', 'integer', 'in:0,1'],
            'cut25' => ['nullable', 'integer', 'in:0,1'],
            'LWF' => ['nullable', 'integer', 'in:0,1'],
            // 1 = Bank, 2 = Cash. 0 stays valid because provisioner-created rows
            // start unset, and rejecting it would block an unrelated edit.
            'salaryMode' => ['nullable', 'integer', 'in:0,1,2'],
            'effectiveFrom' => ['nullable', 'date'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $empSalary = EmpSalary::create($data + [
            'DA' => $data['DA'] ?? 0,
            'CONV' => $data['CONV'] ?? 0,
            'PF' => $data['PF'] ?? 0,
            'PT' => $data['PT'] ?? 0,
            'ESI' => $data['ESI'] ?? 0,
            'cut25' => $data['cut25'] ?? 0,
            'LWF' => $data['LWF'] ?? 0,
            'totalSalAmt' => self::computeTotal($data['basicSalAmt'], $data['DA'] ?? 0, $data['CONV'] ?? 0),
            'salaryMode' => $data['salaryMode'] ?? 0,
            'effectiveFrom' => $data['effectiveFrom'] ?? null,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_SALARY_MASTER', $request->user()->id, 'emp_salary', $empSalary->empSalMasterID, 'Salary record created for employee '.$empSalary->empID);

        $empSalary->refresh();

        return response()->json(['empSalary' => $empSalary->load(['employee', 'grade'])], 201);
    }

    public function update(Request $request, EmpSalary $empSalary): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer', 'exists:emp_master,empID'],
            'gradeID' => ['required', 'integer', 'exists:grade_master,gradeID'],
            'basicSalAmt' => ['required', 'numeric', 'min:0'],
            'DA' => ['nullable', 'numeric', 'min:0'],
            'CONV' => ['nullable', 'numeric', 'min:0'],
            'PF' => ['nullable', 'integer', 'in:0,1'],
            'PT' => ['nullable', 'integer', 'in:0,1'],
            'ESI' => ['nullable', 'integer', 'in:0,1'],
            'cut25' => ['nullable', 'integer', 'in:0,1'],
            'LWF' => ['nullable', 'integer', 'in:0,1'],
            // 1 = Bank, 2 = Cash. 0 stays valid because provisioner-created rows
            // start unset, and rejecting it would block an unrelated edit.
            'salaryMode' => ['nullable', 'integer', 'in:0,1,2'],
            'effectiveFrom' => ['nullable', 'date'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $empSalary,
            [
                'empID' => $data['empID'],
                'gradeID' => $data['gradeID'],
                'basicSalAmt' => $data['basicSalAmt'],
                'DA' => $data['DA'] ?? $empSalary->DA,
                'CONV' => $data['CONV'] ?? $empSalary->CONV,
                'PF' => $data['PF'] ?? $empSalary->PF,
                'PT' => $data['PT'] ?? $empSalary->PT,
                'ESI' => $data['ESI'] ?? $empSalary->ESI,
                'cut25' => $data['cut25'] ?? $empSalary->cut25,
                'LWF' => $data['LWF'] ?? $empSalary->LWF,
                'totalSalAmt' => self::computeTotal($data['basicSalAmt'], $data['DA'] ?? $empSalary->DA, $data['CONV'] ?? $empSalary->CONV),
                'salaryMode' => $data['salaryMode'] ?? $empSalary->salaryMode,
                'effectiveFrom' => $data['effectiveFrom'] ?? $empSalary->effectiveFrom,
                'status' => $data['status'] ?? $empSalary->status,
            ],
            ['empID', 'gradeID', 'basicSalAmt', 'DA', 'CONV', 'PF', 'PT', 'ESI', 'cut25', 'LWF', 'totalSalAmt', 'salaryMode', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'empSalary' => $empSalary->fresh()->load(['employee', 'grade']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'empSalary' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_SALARY_MASTER',
            $request->user()->id,
            'emp_salary',
            $empSalary->empSalMasterID,
            'Salary record updated for employee '.$empSalary->empID,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['empSalary' => $result['record']->load(['employee', 'grade'])]);
    }

    public function destroy(Request $request, EmpSalary $empSalary): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_SALARY_MASTER', $request->user()->id, 'emp_salary', $empSalary->empSalMasterID, 'Salary record soft-deleted for employee '.$empSalary->empID);

        $empSalary->update([
            'status' => EmpSalary::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Salary record deleted.']);
    }

    public function dependencies(): JsonResponse
    {
        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->orderBy('empFirstName')
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName', 'status']);

        $grades = GradeMaster::query()
            ->where('status', GradeMaster::STATUS_ACTIVE)
            ->orderBy('gradeName')
            ->get(['gradeID', 'gradeName', 'status']);

        // Centres are not a field on the salary master - they are reached through
        // the employee's work posting - but the list filter needs the options.
        $centers = Center::query()
            ->where('status', Center::STATUS_ACTIVE)
            ->orderBy('centerName')
            ->get(['centerID', 'centerName', 'status']);

        return response()->json([
            'employees' => $employees,
            'grades' => $grades,
            'centers' => $centers,
        ]);
    }

    private static function computeTotal(float|int|string $basic, float|int|string $da, float|int|string $conv): float
    {
        return round((float) $basic + (float) $da + (float) $conv, 2);
    }
}

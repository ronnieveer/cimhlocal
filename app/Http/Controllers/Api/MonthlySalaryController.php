<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\CompanyMaster;
use App\Models\EmpMaster;
use App\Models\MonthlySalaryTransaction;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use App\Services\MonthlySalaryGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class MonthlySalaryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = MonthlySalaryTransaction::query()
            ->where('status', '!=', MonthlySalaryTransaction::STATUS_DELETED)
            ->with([
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName', 'gender'),
                'salary' => fn ($q) => $q->select(
                    'empSalMasterID',
                    'empID',
                    'basicSalAmt',
                    'DA',
                    'CONV',
                    'PF',
                    'PT',
                    'ESI',
                    'LWF',
                    'salaryMode',
                    'totalSalAmt',
                ),
                'workDetail' => fn ($q) => $q->select(
                    'empWorkDetailID',
                    'empID',
                    'companyMasterID',
                    'centerID',
                    'departmentID',
                    'designationID',
                ),
                'workDetail.company' => fn ($q) => $q->select('companyID', 'companyFullName', 'companyShortName'),
                'workDetail.center' => fn ($q) => $q->select('centerID', 'centerName'),
                'bankDetail' => fn ($q) => $q->select(
                    'empBankDetailID',
                    'empID',
                    'bankName',
                    'bankBranch',
                    'IFSCCode',
                    'bankAccNo',
                ),
                'bankDetail.bank' => fn ($q) => $q->select('bankID', 'bankName'),
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'salTransactionID',
            'sortColumns' => [
                'salTransactionID' => 'salTransactionID',
                'empID' => 'empID',
                'month' => 'month',
                'year' => 'year',
                'grossSal' => 'grossSal',
                'PFAmt' => 'PFAmt',
                'PTAmt' => 'PTAmt',
                'esic' => 'esic',
                'AdvCuttingAmt' => 'AdvCuttingAmt',
                'otherDeduction' => 'otherDeduction',
                'netSal' => 'netSal',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['salTransactionID', 'desc'],
            'select' => [
                'salTransactionID',
                'empID',
                'empSalMasterID',
                'month',
                'year',
                'salaryDate',
                'salCreatedDate',
                'monthDays',
                'basicSalAmt',
                'DA',
                'CONV',
                'totalLeaves',
                'clGiven',
                'workingDays',
                'leaveDeduction',
                'totalLateMarks',
                'lateMarksDeduction',
                'grossSal',
                'PFAmt',
                'PTAmt',
                'esic',
                'AdvCuttingAmt',
                'AutoAdvCuttingAmt',
                'otherDeduction',
                'LWF',
                'remainingCLAdd',
                'CLDaySal',
                'extraCash',
                'netSal',
                'salarystatus',
                'salaryRemaks',
                'remarkStatus',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['salaryRemaks'],
            'filters' => array_merge(
                CimhTableFilterFactory::make([
                    'status' => ['type' => 'exact', 'column' => 'status'],
                    'month' => ['type' => 'exact', 'column' => 'month'],
                    'year' => ['type' => 'exact', 'column' => 'year'],
                    'salTransactionID' => ['type' => 'text', 'column' => 'salTransactionID'],
                    'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
                ]),
                [
                    'companyMasterID' => fn ($q, $value) => $q->whereHas(
                        'workDetail',
                        fn ($work) => $work->where('companyMasterID', (int) $value),
                    ),
                    'centerID' => fn ($q, $value) => $q->whereHas(
                        'workDetail',
                        fn ($work) => $work->where('centerID', (int) $value),
                    ),
                    'salaryMode' => fn ($q, $value) => $q->whereHas(
                        'salary',
                        fn ($salary) => $salary->where('salaryMode', (int) $value),
                    ),
                    'hasPF' => fn ($q, $value) => $q->whereHas(
                        'salary',
                        fn ($salary) => $value
                            ? $salary->where('PF', '>', 0)
                            : $salary->where('PF', '<=', 0),
                    ),
                    'hasESI' => fn ($q, $value) => $q->whereHas(
                        'salary',
                        fn ($salary) => $value
                            ? $salary->where('ESI', 1)
                            : $salary->where('ESI', '!=', 1),
                    ),
                ],
            ),
        ])->respond($request);

        return response()->json($payload);
    }

    public function dependencies(): JsonResponse
    {
        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->orderBy('empCode')
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName', 'status']);

        $companies = CompanyMaster::query()
            ->where('status', CompanyMaster::STATUS_ACTIVE)
            ->orderBy('companyFullName')
            ->get(['companyID', 'companyFullName', 'companyShortName', 'status']);

        $centers = Center::query()
            ->where('status', Center::STATUS_ACTIVE)
            ->orderBy('centerName')
            ->get(['centerID', 'centerName', 'companyMasterID', 'status']);

        return response()->json([
            'employees' => $employees,
            'companies' => $companies,
            'centers' => $centers,
        ]);
    }

    public function show(MonthlySalaryTransaction $transaction): JsonResponse
    {
        $transaction->load(['employee', 'salary', 'workDetail.company', 'workDetail.center', 'bankDetail.bank', 'modifiedBy']);

        return response()->json(['transaction' => $transaction]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'empSalMasterID' => ['nullable', 'integer'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer'],
            'salaryDate' => ['required', 'date'],
            'netSal' => ['nullable', 'numeric'],
            'grossSal' => ['nullable', 'numeric'],
            'basicSalAmt' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
        ]);

        $transaction = MonthlySalaryTransaction::create($data + [
            'salCreatedDate' => now()->toDateString(),
            'monthDays' => 30,
            'basicSalAmt' => $data['basicSalAmt'] ?? 0,
            'DA' => 0,
            'CONV' => 0,
            'totalLeaves' => 0,
            'clGiven' => 0,
            'workingDays' => 0,
            'leaveDeduction' => 0,
            'totalLateMarks' => 0,
            'lateMarksDeduction' => 0,
            'grossSal' => $data['grossSal'] ?? 0,
            'PFAmt' => 0,
            'PTAmt' => 0,
            'esic' => 0,
            'AdvCuttingAmt' => 0,
            'AutoAdvCuttingAmt' => 0,
            'otherDeduction' => 0,
            'LWF' => 0,
            'remainingCLAdd' => 0,
            'CLDaySal' => 0,
            'extraCash' => 0,
            'netSal' => $data['netSal'] ?? 0,
            'salarystatus' => 1,
            'salaryRemaks' => null,
            'remarkStatus' => 0,
            'status' => $data['status'] ?? MonthlySalaryTransaction::STATUS_ACTIVE,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'MONTHLY_SALARY', $request->user()->id, 'monthlySalary', $transaction->salTransactionID, 'Monthly salary created.');

        $transaction->refresh();
        $transaction->load(['employee', 'salary', 'workDetail.company', 'workDetail.center', 'bankDetail.bank', 'modifiedBy']);

        return response()->json(['transaction' => $transaction], 201);
    }

    public function update(Request $request, MonthlySalaryTransaction $transaction): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer'],
            'salaryDate' => ['required', 'date'],
            'netSal' => ['nullable', 'numeric'],
            'grossSal' => ['nullable', 'numeric'],
            'basicSalAmt' => ['nullable', 'numeric'],
            'status' => ['nullable', 'integer', 'in:0,1,2'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $transaction->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'MONTHLY_SALARY', $request->user()->id, 'monthlySalary', $transaction->salTransactionID, 'Monthly salary updated.');

        return response()->json(['transaction' => $transaction->fresh(['employee', 'salary', 'workDetail.company', 'workDetail.center', 'bankDetail.bank', 'modifiedBy'])]);
    }

    public function generate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'empCode' => ['nullable', 'string', 'max:50'],
            'companyMasterID' => ['nullable', 'integer', 'exists:company_master,companyID'],
            'centerID' => ['nullable', 'integer', 'exists:center_master,centerID'],
        ]);

        $month = (int) $data['month'];
        $year = (int) $data['year'];
        $generator = new MonthlySalaryGenerator($request->user()->id);
        $empCode = trim((string) ($data['empCode'] ?? ''));

        try {
            if ($empCode !== '') {
                $result = $generator->generateForEmployee($empCode, $month, $year);
                $employee = $result['employee'];

                ActivityLogger::record(
                    'CREATE',
                    'MONTHLY_SALARY_GENERATE',
                    $request->user()->id,
                    'monthlySalary',
                    null,
                    "Generated monthly salary for {$employee['empCode']} for {$month}/{$year}.",
                );

                return response()->json([
                    'message' => "Salary generated for {$employee['empCode']} - {$employee['employeeName']}.",
                    ...$result,
                ]);
            }

            $result = $generator->generateBulk(
                $month,
                $year,
                isset($data['companyMasterID']) ? (int) $data['companyMasterID'] : null,
                isset($data['centerID']) ? (int) $data['centerID'] : null,
            );

            $message = "Generated {$result['created']} salary record(s) for {$month}/{$year}.";

            if ($result['skipped'] > 0) {
                $message .= " Skipped {$result['skipped']} already generated.";
            }

            if ($result['skippedWithoutSalary'] > 0) {
                $message .= " {$result['skippedWithoutSalary']} employee(s) had no active salary structure or contract.";
            }

            ActivityLogger::record(
                'CREATE',
                'MONTHLY_SALARY_GENERATE',
                $request->user()->id,
                'monthlySalary',
                null,
                "Generated {$result['created']} monthly salary record(s) for {$month}/{$year}.",
            );

            return response()->json([
                'message' => $message,
                ...$result,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(MonthlySalaryTransaction $transaction): JsonResponse
    {
        ActivityLogger::record('DELETE', 'MONTHLY_SALARY', request()->user()->id, 'monthlySalary', $transaction->salTransactionID, 'Monthly salary soft-deleted.');

        $transaction->update([
            'status' => MonthlySalaryTransaction::STATUS_DELETED,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Monthly salary deleted.']);
    }
}

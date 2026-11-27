<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Center;
use App\Models\CompanyMaster;
use App\Models\EmpExtraWork;
use App\Models\EmpMaster;
use App\Models\EmpSalary;
use App\Models\EmpWorkDetail;
use App\Services\ActivityLogger;
use App\Services\CimhTableList;
use App\Services\OptimisticRecordUpdater;
use App\Services\ReportLayoutService;
use App\Services\SalaryExtraWorkReportService;
use App\Support\MonthYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalaryExtraWorkController extends Controller
{
    /**
     * Filter definitions shared by the list and the report.
     *
     * They live in one place because a report that quietly used different filters
     * from the grid it was generated from would be worse than no report at all.
     *
     * centerid arrives as an array from the multi-select (centerid[]=1&centerid[]=2).
     * CimhTableList only skips a filter when the value is '' or null, so an empty
     * array would fall through into whereIn() with no values and match nothing -
     * hence the guard inside the closure rather than outside it.
     *
     * The request keys are never interpolated into SQL; every one is bound as a
     * parameter by the builder.
     *
     * @return array<string, callable>
     */
    private function filterDefinitions(): array
    {
        return [
            'status' => fn ($q, $value) => $q->where('status', (int) $value),
            'month' => fn ($q, $value) => $q->where('month', (int) $value),
            'year' => fn ($q, $value) => $q->where('year', (int) $value),
            'centerid' => function ($q, $value) {
                $ids = array_values(array_filter(array_map('intval', (array) $value)));

                if ($ids === []) {
                    return;
                }

                $q->whereIn('centerid', $ids);
            },
        ];
    }

    /**
     * Applies filterDefinitions() to an arbitrary builder - the same way
     * CimhTableList does internally, so the report sees exactly what the grid sees.
     */
    private function applyFilters(Builder $query, Request $request): void
    {
        foreach ($this->filterDefinitions() as $key => $handler) {
            if (! $request->has($key)) {
                continue;
            }

            $value = $request->input($key);

            if ($value === '' || is_null($value)) {
                continue;
            }

            $handler($query, $value);
        }
    }

    /**
     * Server-side report of the currently filtered rows.
     *
     * Generated on the server rather than from the browser because the grid hands
     * the client at most local_mode_max_records (500) rows and falls back to
     * cursor pagination beyond that - a client-side export of the same data would
     * silently produce a short report. Streamed straight back, so nothing is
     * written to disk and there is no generated file left behind to clean up.
     */
    public function report(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'format' => ['nullable', 'string', 'in:pdf,xlsx,docx'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'centerid' => ['nullable'],
            'centerid.*' => ['integer', 'exists:center_master,centerID'],
            'companyName' => ['nullable', 'string', 'max:150'],
            'bankName' => ['nullable', 'string', 'max:100'],
            'branchName' => ['nullable', 'string', 'max:100'],
        ]);

        $query = EmpExtraWork::query()
            ->where('status', '!=', EmpExtraWork::STATUS_DELETED)
            ->with([
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
                'center' => fn ($q) => $q->select('centerID', 'centerName'),
            ]);

        $this->applyFilters($query, $request);

        $rows = $query->orderByDesc('year')->orderByDesc('month')->orderBy('empextraworkid')->get();

        $format = $validated['format'] ?? 'pdf';
        $label = $this->reportFilterLabel($request);

        $layout = app(ReportLayoutService::class)->current();

        // Header text chosen in the Salary Transfer Report dialog. The period is
        // derived from the same month/year that filter the rows, so the heading
        // and the data can never disagree.
        $meta = array_filter([
            'companyName' => $request->input('companyName') ?: $layout->companyName,
            'bankName' => $request->input('bankName') ?: $layout->bankName,
            'branchName' => $request->input('branchName') ?: $layout->branchName,
            'headerText' => $layout->headerText,
            'footerText' => $layout->footerText,
            'period' => $this->salaryPeriodLabel($request),
        ]);

        return app(SalaryExtraWorkReportService::class)->stream(
            $format,
            $rows,
            ($layout->title ?: 'Salary Transfer Report').$label,
            $meta,
            [
                'columns' => app(ReportLayoutService::class)->columns($layout),
                'showTotals' => (bool) $layout->showTotals,
                'headerText' => $layout->headerText,
                'footerText' => $layout->footerText,
            ]
        );
    }

    /**
     * "October-2026" style period heading, or null when the report is not scoped
     * to a single month.
     */
    private function salaryPeriodLabel(Request $request): ?string
    {
        $month = $request->input('month');
        $year = $request->input('year');

        if (! $month || ! $year) {
            return null;
        }

        return MonthYear::monthName((int) $month).'-'.$year;
    }

    /**
     * Human-readable description of the filters a report was generated with, so
     * the PDF/Excel header states its own scope instead of leaving the reader to
     * guess what "all rows" meant.
     */
    private function reportFilterLabel(Request $request): string
    {
        $parts = [];

        $month = $request->input('month');

        if ($month !== null && $month !== '') {
            $parts[] = 'Month: '.MonthYear::monthName((int) $month);
        }

        $year = $request->input('year');

        if ($year !== null && $year !== '') {
            $parts[] = 'Year: '.(int) $year;
        }

        $centers = array_values(array_filter(array_map('intval', (array) $request->input('centerid'))));

        if ($centers !== []) {
            $names = Center::query()
                ->whereIn('centerID', $centers)
                ->orderBy('centerName')
                ->pluck('centerName')
                ->all();

            $parts[] = 'Center: '.($names === [] ? implode(', ', $centers) : implode(', ', $names));
        }

        return $parts === [] ? ' (All Records)' : ' ('.implode(' | ', $parts).')';
    }

    public function index(Request $request): JsonResponse
    {
        $builder = EmpExtraWork::query()
            ->where('status', '!=', EmpExtraWork::STATUS_DELETED)
            ->with([
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
                'employee' => fn ($q) => $q->select('empID', 'empCode', 'empFirstName', 'empLastName'),
                'center' => fn ($q) => $q->select('centerID', 'centerName'),
            ]);

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'empextraworkid',
            'sortColumns' => [
                'empextraworkid' => 'empextraworkid',
                'empid' => 'empid',
                'centerid' => 'centerid',
                'month' => 'month',
                'year' => 'year',
                'status' => 'status',
                'modifiedDateTime' => 'modifiedDateTime',
            ],
            'defaultSort' => ['empextraworkid', 'desc'],
            'select' => [
                'empextraworkid',
                'empid',
                'centerid',
                'month',
                'year',
                'grosssal',
                'extraworkdays',
                'extraworkamount',
                'remarks',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['empid', 'month', 'year'],
            'filters' => $this->filterDefinitions(),
        ])->respond($request);

        return response()->json($payload);
    }

    public function show(EmpExtraWork $extraWork): JsonResponse
    {
        return response()->json(['extraWork' => $extraWork->load(['employee', 'center'])]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empid' => ['required', 'integer', 'exists:emp_master,empID'],
            'centerid' => ['required', 'integer', 'exists:center_master,centerID'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'grosssal' => ['nullable', 'numeric', 'min:0'],
            'extraworkdays' => ['nullable', 'numeric', 'min:0'],
            'extraworkamount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $extraWork = EmpExtraWork::create($data + [
            'grosssal' => $data['grosssal'] ?? 0,
            'extraworkdays' => $data['extraworkdays'] ?? 0,
            'extraworkamount' => $data['extraworkamount'] ?? 0,
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'EMP_EXTRA_WORK', $request->user()->id, 'emp_extra_work', $extraWork->empextraworkid, 'Extra work record created for employee '.$extraWork->empid);

        $extraWork->refresh();

        return response()->json(['extraWork' => $extraWork->load(['employee', 'center'])], 201);
    }

    public function update(Request $request, EmpExtraWork $extraWork): JsonResponse
    {
        $data = $request->validate([
            'empid' => ['required', 'integer', 'exists:emp_master,empID'],
            'centerid' => ['required', 'integer', 'exists:center_master,centerID'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2000,2100'],
            'grosssal' => ['nullable', 'numeric', 'min:0'],
            'extraworkdays' => ['nullable', 'numeric', 'min:0'],
            'extraworkamount' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $result = app(OptimisticRecordUpdater::class)->update(
            $extraWork,
            [
                'empid' => $data['empid'],
                'centerid' => $data['centerid'],
                'month' => $data['month'],
                'year' => $data['year'],
                'grosssal' => $data['grosssal'] ?? $extraWork->grosssal,
                'extraworkdays' => $data['extraworkdays'] ?? $extraWork->extraworkdays,
                'extraworkamount' => $data['extraworkamount'] ?? $extraWork->extraworkamount,
                'remarks' => $data['remarks'] ?? $extraWork->remarks,
                'status' => $data['status'] ?? $extraWork->status,
            ],
            ['empid', 'centerid', 'month', 'year', 'grosssal', 'extraworkdays', 'extraworkamount', 'remarks', 'status'],
            (int) $data['version'],
            $request->user()->id,
        );

        if ($result['conflict']) {
            return response()->json([
                'message' => 'This record was modified by another user while you were editing it. Your changes were not saved.',
                'extraWork' => $extraWork->fresh()->load(['employee', 'center']),
            ], 409);
        }

        if (! $result['changed']) {
            return response()->json([
                'extraWork' => $result['record'],
                'changed' => false,
                'message' => 'No changes to save.',
            ]);
        }

        ActivityLogger::record(
            'UPDATE',
            'EMP_EXTRA_WORK',
            $request->user()->id,
            'emp_extra_work',
            $extraWork->empextraworkid,
            'Extra work record updated for employee '.$extraWork->empid,
            $result['changes']['old'],
            $result['changes']['new'],
        );

        return response()->json(['extraWork' => $result['record']->load(['employee', 'center'])]);
    }

    public function destroy(Request $request, EmpExtraWork $extraWork): JsonResponse
    {
        ActivityLogger::record('DELETE', 'EMP_EXTRA_WORK', $request->user()->id, 'emp_extra_work', $extraWork->empextraworkid, 'Extra work record soft-deleted for employee '.$extraWork->empid);

        $extraWork->update([
            'status' => EmpExtraWork::STATUS_INACTIVE,
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        return response()->json(['message' => 'Extra work record deleted.']);
    }

    /**
     * Type-ahead employee lookup for the Add form.
     *
     * Separate from dependencies() because that returns every active employee, and a
     * payroll list can run to thousands - the form only wants the handful the user is
     * actually typing. Matches on employee code as well as name, because staff are
     * commonly looked up by their code.
     *
     * Carries the centre and gross salary so selecting a result fills both in without
     * a second round trip.
     */
    public function searchEmployees(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['required', 'string', 'min:3', 'max:60'],
            'limit' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $term = trim($validated['search']);

        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->where(function ($query) use ($term) {
                $like = '%'.$term.'%';

                $query->where('empCode', 'like', $like)
                    ->orWhere('empFirstName', 'like', $like)
                    ->orWhere('empLastName', 'like', $like)
                    // "Rahul Sharma" typed without the space should still find him, so
                    // the spaces are stripped from both sides of the comparison.
                    ->orWhereRaw("REPLACE(CONCAT(empFirstName, ' ', empLastName), ' ', '') LIKE ?", [$like]);
            })
            ->orderBy('empFirstName')
            ->limit((int) ($validated['limit'] ?? 20))
            ->with([
                'workDetails' => fn ($q) => $q
                    ->where('status', EmpWorkDetail::STATUS_ACTIVE)
                    ->orderByDesc('empWorkDetailID')
                    ->limit(1),
                'salary' => fn ($q) => $q
                    ->where('status', EmpSalary::STATUS_ACTIVE)
                    ->orderByDesc('empSalMasterID')
                    ->limit(1),
            ])
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName', 'status'])
            ->map(function (EmpMaster $employee) {
                $work = $employee->workDetails->first();
                $salary = $employee->salary->first();

                return [
                    'empID' => $employee->empID,
                    'empCode' => $employee->empCode,
                    'empFirstName' => $employee->empFirstName,
                    'empLastName' => $employee->empLastName,
                    'centerID' => $work?->centerID,
                    'grossSal' => $salary?->totalSalAmt,
                ];
            })
            ->values();

        return response()->json(['employees' => $employees]);
    }

    public function dependencies(): JsonResponse
    {
        // Each employee carries their posting centre and gross salary so the Add
        // form can fill both in the moment an employee is picked, instead of
        // asking the user to look the two values up and type them.
        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->orderBy('empFirstName')
            ->with([
                'workDetails' => fn ($q) => $q
                    ->where('status', EmpWorkDetail::STATUS_ACTIVE)
                    ->orderByDesc('empWorkDetailID')
                    ->limit(1),
                'salary' => fn ($q) => $q
                    ->where('status', EmpSalary::STATUS_ACTIVE)
                    ->orderByDesc('empSalMasterID')
                    ->limit(1),
            ])
            ->get(['empID', 'empCode', 'empFirstName', 'empLastName', 'status'])
            ->map(function (EmpMaster $employee) {
                $work = $employee->workDetails->first();
                $salary = $employee->salary->first();

                return [
                    'empID' => $employee->empID,
                    'empCode' => $employee->empCode,
                    'empFirstName' => $employee->empFirstName,
                    'empLastName' => $employee->empLastName,
                    'status' => $employee->status,
                    'centerID' => $work?->centerID,
                    'grossSal' => $salary?->totalSalAmt,
                ];
            })
            ->values();

        $centers = Center::query()
            ->where('status', Center::STATUS_ACTIVE)
            ->orderBy('centerName')
            ->get(['centerID', 'centerName', 'status']);

        return response()->json(['employees' => $employees, 'centers' => $centers]);
    }

    /**
     * Companies offered by the Salary Transfer Report dialog. The dialog fills
     * Bank and Branch from the chosen company, and company_master already stores
     * both (cobank / cobranch), so the user types nothing.
     *
     * Gated on this module's own export permission rather than read:masters-company
     * so exporting a report never depends on access to Company Master.
     */
    public function reportCompanies(): JsonResponse
    {
        $companies = CompanyMaster::query()
            ->where('status', CompanyMaster::STATUS_ACTIVE)
            ->orderBy('companyFullName')
            ->get(['companyID', 'companyFullName', 'cobank', 'cobranch'])
            ->map(fn (CompanyMaster $company) => [
                'companyID' => $company->companyID,
                'companyFullName' => $company->companyFullName,
                'bankName' => $company->cobank ?? '',
                'branchName' => $company->cobranch ?? '',
            ])
            ->values();

        return response()->json(['companies' => $companies]);
    }
}

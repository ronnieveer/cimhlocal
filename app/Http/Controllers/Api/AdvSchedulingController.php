<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdvSchedulingDetail;
use App\Models\AdvSchedulingMaster;
use App\Models\EmpMaster;
use App\Services\ActivityLogger;
use App\Services\CimhTableFilterFactory;
use App\Services\CimhTableList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdvSchedulingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $builder = AdvSchedulingMaster::query()
            ->where('status', '!=', AdvSchedulingMaster::STATUS_DELETED)
            ->withAdvanceTotals()
            ->with([
                'employee' => fn ($q) => $q->select('empID', 'empFirstName', 'empLastName'),
                'employee.activeWorkDetail' => fn ($q) => $q->select('empID', 'empWorkDetailID', 'centerID'),
                'employee.activeWorkDetail.center' => fn ($q) => $q->select('centerID', 'centerName'),
                'modifiedBy' => fn ($q) => $q->select('id', 'user_name'),
            ])
            ->withCount('details');

        $payload = CimhTableList::make($builder, [
            'primaryKey' => 'advSchedulingMasterID',
            'sortColumns' => [
                'advSchedulingMasterID' => 'advSchedulingMasterID',
                'empID' => 'empID',
                'advAmtTaken' => 'advAmtTaken',
                'returnAmtPerMonth' => 'returnAmtPerMonth',
                'fromDate' => 'fromDate',
                'status' => 'status',
                'createdDateTime' => 'createdDateTime',
                'modifiedDateTime' => 'modifiedDateTime',
                'modifiedUser' => 'modifiedUser',
            ],
            'defaultSort' => ['advSchedulingMasterID', 'desc'],
            'select' => [
                'advSchedulingMasterID',
                'empID',
                'advAmtTaken',
                'advAmtTakenDate',
                'returnAmtPerMonth',
                'fromDate',
                'toDate',
                'revisedDate',
                'remark',
                'status',
                'version',
                'createdUser',
                'createdDateTime',
                'modifiedUser',
                'modifiedDateTime',
            ],
            'searchable' => ['remark'],
            'filters' => array_merge(CimhTableFilterFactory::make([
                'status' => ['type' => 'exact', 'column' => 'status'],
                'empID' => ['type' => 'exact', 'column' => 'empID'],
                'advSchedulingMasterID' => ['type' => 'text', 'column' => 'advSchedulingMasterID'],
                'modifiedUser' => ['type' => 'in', 'column' => 'modifiedUser'],
            ]), [
                'advanceStatus' => fn (Builder $q, mixed $value) => $this->applyAdvanceStatusFilter($q, (string) $value),
            ]),
        ])->respond($request);

        foreach ($payload['data'] as $row) {
            $row->employeeName = $this->employeeName($row->employee);
            $row->centerName = $row->employee?->activeWorkDetail?->center?->centerName ?? '—';
        }

        return response()->json($payload);
    }

    public function history(EmpMaster $employee): JsonResponse
    {
        $history = AdvSchedulingMaster::query()
            ->withAdvanceTotals()
            ->where('empID', $employee->empID)
            ->where('status', '!=', AdvSchedulingMaster::STATUS_DELETED)
            ->orderByDesc('fromDate')
            ->orderByDesc('advSchedulingMasterID')
            ->get([
                'advSchedulingMasterID',
                'empID',
                'advAmtTaken',
                'advAmtTakenDate',
                'returnAmtPerMonth',
                'fromDate',
                'status',
                'remark',
            ]);

        return response()->json(['history' => $history]);
    }

    public function show(AdvSchedulingMaster $schedule): JsonResponse
    {
        $schedule = AdvSchedulingMaster::query()
            ->withAdvanceTotals()
            ->findOrFail($schedule->advSchedulingMasterID);
        $schedule->load(['details', 'employee', 'modifiedBy']);

        return response()->json(['schedule' => $schedule]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'advAmtTaken' => ['required', 'numeric', 'min:0'],
            'advAmtTakenDate' => ['required', 'date'],
            'returnAmtPerMonth' => ['required', 'numeric', 'min:0'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['nullable', 'date'],
            'revisedDate' => ['nullable', 'date'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
        ]);

        $schedule = AdvSchedulingMaster::create($data + [
            'status' => $data['status'] ?? 1,
            'createdUser' => $request->user()->id,
            'createdDateTime' => now(),
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('CREATE', 'ADV_SCHEDULING', $request->user()->id, 'advScheduling', $schedule->advSchedulingMasterID, 'Advance scheduling created.');

        $schedule = AdvSchedulingMaster::query()
            ->withAdvanceTotals()
            ->findOrFail($schedule->advSchedulingMasterID);
        $schedule->load(['details', 'employee', 'modifiedBy']);

        return response()->json(['schedule' => $schedule], 201);
    }

    public function update(Request $request, AdvSchedulingMaster $schedule): JsonResponse
    {
        $data = $request->validate([
            'empID' => ['required', 'integer'],
            'advAmtTaken' => ['required', 'numeric', 'min:0'],
            'advAmtTakenDate' => ['required', 'date'],
            'returnAmtPerMonth' => ['required', 'numeric', 'min:0'],
            'fromDate' => ['required', 'date'],
            'toDate' => ['nullable', 'date'],
            'revisedDate' => ['nullable', 'date'],
            'remark' => ['nullable', 'string'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);

        $schedule->update($data + [
            'modifiedUser' => $request->user()->id,
            'modifiedDateTime' => now(),
        ]);

        ActivityLogger::record('UPDATE', 'ADV_SCHEDULING', $request->user()->id, 'advScheduling', $schedule->advSchedulingMasterID, 'Advance scheduling updated.');

        $schedule = AdvSchedulingMaster::query()
            ->withAdvanceTotals()
            ->findOrFail($schedule->advSchedulingMasterID);
        $schedule->load(['details', 'employee', 'modifiedBy']);

        return response()->json(['schedule' => $schedule]);
    }

    public function destroy(AdvSchedulingMaster $schedule): JsonResponse
    {
        ActivityLogger::record('DELETE', 'ADV_SCHEDULING', request()->user()->id, 'advScheduling', $schedule->advSchedulingMasterID, 'Advance scheduling soft-deleted.');

        $schedule->update([
            'status' => AdvSchedulingMaster::STATUS_INACTIVE,
            'modifiedUser' => request()->user()->id,
            'modifiedDateTime' => now(),
        ]);

        AdvSchedulingDetail::where('advSchedulingMasterID', $schedule->advSchedulingMasterID)->update([
            'status' => AdvSchedulingDetail::STATUS_INACTIVE,
        ]);

        return response()->json(['message' => 'Advance scheduling deleted.']);
    }

    private function employeeName(?EmpMaster $employee): string
    {
        if ($employee === null) {
            return '—';
        }

        return trim(($employee->empFirstName ?? '').' '.($employee->empLastName ?? '')) ?: "Emp #{$employee->empID}";
    }

    /**
     * Outstanding = advance taken minus active salary deductions and active
     * return vouchers. The expression uses only fixed column names so it can
     * be applied as a whitelisted CimhTableList filter without user SQL.
     */
    private function returnedAmountExpression(): string
    {
        return '(
            (SELECT COALESCE(SUM(d.returningAmt), 0)
               FROM adv_scheduling_details d
              WHERE d.advSchedulingMasterID = adv_scheduling_master.advSchedulingMasterID
                AND d.status = 1)
            + (SELECT COALESCE(SUM(v.voucherAmount), 0)
                 FROM emp_adv_return_voucher v
                WHERE v.empID = adv_scheduling_master.empID
                  AND v.status = 1)
        )';
    }

    private function applyAdvanceStatusFilter(Builder $query, string $value): void
    {
        $expression = $this->returnedAmountExpression();

        if ($value === 'completed') {
            $query->whereRaw("advAmtTaken <= {$expression}");

            return;
        }

        if ($value === 'pending') {
            $query->whereRaw("advAmtTaken > {$expression}");
        }
    }
}

<?php

namespace App\Services;

use App\Models\EmpContractDetail;
use App\Models\EmpMaster;
use App\Models\EmpSalary;
use App\Models\MonthlySalaryTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Generates monthly salary transactions from the employee salary structure.
 *
 * The calculation is a PHP port of the legacy
 * MonthlySalTransactionModel::GenerateSalaryView() / GenerateSalaryForEmp()
 * queries so the new application keeps producing the same payroll figures:
 * leave and new-joinee deductions, late-mark deductions, advance recovery,
 * professional tax, provident fund, ESI and other deductions.
 */
class MonthlySalaryGenerator
{
    public function __construct(private readonly int $userId) {}

    /**
     * Regenerate one employee's salary for a month.
     *
     * @return array{created: int, employee: array<string, mixed>}
     */
    public function generateForEmployee(string $empCode, int $month, int $year): array
    {
        $employee = EmpMaster::query()
            ->where('empCode', trim($empCode))
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->first();

        if (! $employee) {
            throw new RuntimeException("No active employee found with EMP code {$empCode}.");
        }

        $period = $this->period($month, $year);
        $salary = $this->salaryFor($employee->empID);
        $contract = $this->contractFor($employee->empID, $period['to']);

        if (! $salary || ! $contract) {
            throw new RuntimeException("No active salary structure or contract found for {$employee->empCode}.");
        }

        $transaction = DB::transaction(function () use ($employee, $salary, $contract, $period): MonthlySalaryTransaction {
            $this->resetEmployeeMonth($employee->empID, $period);

            $row = $this->buildTransactionRow($employee, $salary, $contract, $period, false);

            $transaction = MonthlySalaryTransaction::create($row['attributes']);

            $this->finaliseEmployeeMonth($employee->empID, $row, $period);

            return $transaction;
        });

        return [
            'created' => 1,
            'employee' => $this->employeeSummary($transaction),
        ];
    }

    /**
     * Generate salary for every eligible employee that has no live transaction
     * for the month yet.
     *
     * @return array{created: int, skipped: int, skippedWithoutSalary: int, employees: array<int, array<string, mixed>>}
     */
    public function generateBulk(
        int $month,
        int $year,
        ?int $companyMasterID = null,
        ?int $centerID = null,
    ): array {
        $period = $this->period($month, $year);

        $employees = EmpMaster::query()
            ->where('status', EmpMaster::STATUS_ACTIVE)
            ->when($companyMasterID !== null || $centerID !== null, function ($query) use ($companyMasterID, $centerID): void {
                $query->whereHas('workDetails', function ($work) use ($companyMasterID, $centerID): void {
                    $work->where('status', 1)
                        ->when($companyMasterID !== null, fn ($q) => $q->where('companyMasterID', $companyMasterID))
                        ->when($centerID !== null, fn ($q) => $q->where('centerID', $centerID));
                });
            })
            ->orderBy('empID')
            ->get();

        $alreadyGenerated = MonthlySalaryTransaction::query()
            ->where('month', $month)
            ->where('year', $year)
            ->where('status', '!=', MonthlySalaryTransaction::STATUS_DELETED)
            ->pluck('empID')
            ->flip();

        $created = 0;
        $skipped = 0;
        $skippedWithoutSalary = 0;
        $summaries = [];

        DB::transaction(function () use (
            $employees,
            $alreadyGenerated,
            $period,
            &$created,
            &$skipped,
            &$skippedWithoutSalary,
            &$summaries,
        ): void {
            foreach ($employees as $employee) {
                if ($alreadyGenerated->has($employee->empID)) {
                    $skipped++;

                    continue;
                }

                $salary = $this->salaryFor($employee->empID);
                $contract = $this->contractFor($employee->empID, $period['to']);

                if (! $salary || ! $contract) {
                    $skippedWithoutSalary++;

                    continue;
                }

                $this->resetEmployeeMonth($employee->empID, $period);

                $row = $this->buildTransactionRow($employee, $salary, $contract, $period, true);

                $transaction = MonthlySalaryTransaction::create($row['attributes']);

                $this->finaliseEmployeeMonth($employee->empID, $row, $period);

                $created++;
                $summaries[] = $this->employeeSummary($transaction);
            }
        });

        return [
            'created' => $created,
            'skipped' => $skipped,
            'skippedWithoutSalary' => $skippedWithoutSalary,
            'employees' => $summaries,
        ];
    }

    /**
     * @return array{month: int, year: int, monthKey: string, monthDays: int, from: Carbon, to: Carbon}
     */
    private function period(int $month, int $year): array
    {
        $from = Carbon::create($year, $month, 1)->startOfDay();

        return [
            'month' => $month,
            'year' => $year,
            'monthKey' => str_pad((string) $month, 2, '0', STR_PAD_LEFT),
            'monthDays' => $from->daysInMonth,
            'from' => $from,
            'to' => $from->copy()->endOfMonth()->startOfDay(),
        ];
    }

    /**
     * Undo anything a previous run of this month did for the employee: put the
     * other deductions back on the books, deactivate the advance recovery that
     * was posted at month-end and remove the old transaction rows.
     *
     * @param  array{from: Carbon, to: Carbon}  $period
     */
    private function resetEmployeeMonth(int $empID, array $period): void
    {
        DB::table('emp_other_deduction')
            ->where('empID', $empID)
            ->whereBetween('deductionDate', [$period['from']->toDateString(), $period['to']->toDateString()])
            ->update(['status' => 1]);

        DB::table('adv_scheduling_details')
            ->where('empID', $empID)
            ->whereDate('transactionDate', $period['to']->toDateString())
            ->update(['status' => 0]);

        MonthlySalaryTransaction::query()
            ->where('empID', $empID)
            ->where('month', $period['month'])
            ->where('year', $period['year'])
            ->delete();
    }

    /**
     * @param  array{attributes: array<string, mixed>, advanceMasterID: ?int}  $row
     * @param  array{from: Carbon, to: Carbon}  $period
     */
    private function finaliseEmployeeMonth(int $empID, array $row, array $period): void
    {
        DB::table('emp_other_deduction')
            ->where('empID', $empID)
            ->whereBetween('deductionDate', [$period['from']->toDateString(), $period['to']->toDateString()])
            ->update(['status' => 0]);

        $advanceCut = (float) $row['attributes']['AdvCuttingAmt'];

        if ($row['advanceMasterID'] === null || $advanceCut <= 0) {
            return;
        }

        DB::table('adv_scheduling_details')->insert([
            'advSchedulingMasterID' => $row['advanceMasterID'],
            'empID' => $empID,
            'returningAmt' => $advanceCut,
            'transactionDate' => $period['to']->toDateString(),
            'status' => 1,
            'version' => 1,
            'createdUser' => $this->userId,
            'createdDateTime' => now(),
            'modifiedUser' => $this->userId,
            'modifiedDateTime' => now(),
        ]);

        $this->closeAdvanceIfSettled($row['advanceMasterID']);
    }

    /**
     * @return array{attributes: array<string, mixed>, advanceMasterID: ?int}|null
     */
    private function buildTransactionRow(EmpMaster $employee, array $period, bool $bulk): ?array
    {
        $salary = EmpSalary::query()
            ->where('empID', $employee->empID)
            ->where('status', EmpSalary::STATUS_ACTIVE)
            ->orderByDesc('effectiveFrom')
            ->orderByDesc('empSalMasterID')
            ->first();

        $contract = EmpContractDetail::query()
            ->where('empID', $employee->empID)
            ->where('status', EmpContractDetail::STATUS_ACTIVE)
            ->where('contractStartDate', '<=', $period['to']->toDateString())
            ->orderByDesc('contractStartDate')
            ->orderByDesc('empContractDetailID')
            ->first();

        if (! $salary || ! $contract) {
            return null;
        }

        $monthDays = $period['monthDays'];
        $basicSalAmt = (float) $salary->basicSalAmt;
        $da = (float) $salary->DA;
        $conv = (float) $salary->CONV;
        $basicPlusDa = $basicSalAmt + $da;
        $perDaySal = $monthDays > 0 ? $basicPlusDa / $monthDays : 0.0;

        $joinDay = $this->joinDay($contract, $period);
        $leave = $this->leaveTotals($employee->empID, $contract, $period);
        $lateMarks = $this->lateMarks($employee->empID, $period);
        $otherDeduction = $this->otherDeduction($employee->empID, $period);
        $advance = $this->advanceCutting($employee->empID, $period['to']);

        $leaveDays = $leave['noOfDays'] - $leave['clGiven'];
        $leaveDeductionRaw = ($joinDay + $leaveDays) * $perDaySal;
        $lateMarksDeduction = floor($lateMarks / 3) * ($perDaySal / 2);

        $grossSal = round((float) $salary->totalSalAmt - $lateMarksDeduction - max($leaveDeductionRaw, 0));

        // PT and PF are calculated on the salary net of leave and new-joinee
        // days. PF also removes the late-mark deduction, matching the legacy SQL.
        $ptTaxable = (float) $salary->totalSalAmt - ($joinDay * $perDaySal) - ($leaveDays * $perDaySal);
        $pfTaxable = $ptTaxable - $lateMarksDeduction;

        $ptAmt = $this->professionalTax($salary, $ptTaxable, (string) $employee->gender, $period['month']);
        $pfAmt = round($this->providentFund($salary, $pfTaxable, $basicPlusDa));
        $esic = (int) $salary->ESI === 1 ? round((float) $salary->totalSalAmt * 0.0075, 2) : 0.0;

        // The legacy LWF expression always returned 0; kept explicit so the
        // column keeps a value even when the flag is set.
        $lwf = 0.0;

        $advanceCutting = round($advance['amount']);
        $otherDeduction = round($otherDeduction);
        $netSal = round($grossSal - $pfAmt - $ptAmt - $advanceCutting - $otherDeduction - $lwf - $esic);

        if ($bulk) {
            $totalLeaves = $leave['noOfDays'] + $joinDay;
            $workingDays = $monthDays - $leave['noOfDays'] - $joinDay + $leave['clGiven'];
            [$remainingClAdd, $clDaySal] = $this->closingLeaveAdjustment($employee->empID, $contract, $period, $leave['clGiven'], $perDaySal);
        } else {
            $totalLeaves = $leave['noOfDays'];
            $workingDays = $monthDays - max(0, round($leaveDeductionRaw));
            $remainingClAdd = 0.0;
            $clDaySal = 0.0;
        }

        $remarks = DB::table('emp_salary_remarks')
            ->where('empID', $employee->empID)
            ->where('status', 1)
            ->where('year', (string) $period['year'])
            ->where('month', $period['monthKey'])
            ->orderByDesc('empSalRemarksID')
            ->value('remarks');

        return [
            'attributes' => [
                'empID' => $employee->empID,
                'empSalMasterID' => $salary->empSalMasterID,
                'month' => $period['month'],
                'year' => $period['year'],
                'salaryDate' => $period['to']->toDateString(),
                'salCreatedDate' => now()->toDateString(),
                'monthDays' => $monthDays,
                'basicSalAmt' => $basicSalAmt,
                'DA' => $da,
                'CONV' => $conv,
                'totalLeaves' => $totalLeaves,
                'clGiven' => $leave['clGiven'],
                'workingDays' => $workingDays,
                'leaveDeduction' => max(0, round($leaveDeductionRaw)),
                'totalLateMarks' => $lateMarks,
                'lateMarksDeduction' => round($lateMarksDeduction),
                'grossSal' => $grossSal,
                'PFAmt' => $pfAmt,
                'PTAmt' => $ptAmt,
                'esic' => $esic,
                'AdvCuttingAmt' => $advanceCutting,
                'AutoAdvCuttingAmt' => $advanceCutting,
                'otherDeduction' => $otherDeduction,
                'LWF' => (int) $lwf,
                'remainingCLAdd' => $remainingClAdd,
                'CLDaySal' => $clDaySal,
                'extraCash' => 0,
                'netSal' => $netSal,
                'salarystatus' => 1,
                'salaryRemaks' => $remarks,
                'remarkStatus' => 0,
                'status' => MonthlySalaryTransaction::STATUS_ACTIVE,
                'createdUser' => $this->userId,
                'createdDateTime' => now(),
                'modifiedUser' => $this->userId,
                'modifiedDateTime' => now(),
            ],
            'advanceMasterID' => $advance['masterID'],
        ];
    }

    private function joinDay(EmpContractDetail $contract, array $period): int
    {
        $start = $contract->contractStartDate;

        if (! $start) {
            return 0;
        }

        $startDate = $start->toDateString();

        if ($startDate <= $period['from']->toDateString() || $startDate > $period['to']->toDateString()) {
            return 0;
        }

        return max(0, $start->day - 1);
    }

    /**
     * @return array{noOfDays: float, clGiven: float}
     */
    private function leaveTotals(int $empID, EmpContractDetail $contract, array $period): array
    {
        $query = DB::table('leave_details')
            ->where('empID', $empID)
            ->where('status', 1)
            ->whereBetween('leaveDate', [$period['from']->toDateString(), $period['to']->toDateString()]);

        if ($contract->contractStartDate) {
            $query->where('leaveDate', '>=', $contract->contractStartDate->toDateString());
        }

        $row = $query
            ->selectRaw('COALESCE(SUM(leaveDay), 0) as noOfDays, COALESCE(SUM(CLGiven), 0) as clGiven')
            ->first();

        return [
            'noOfDays' => (float) ($row->noOfDays ?? 0),
            'clGiven' => (float) ($row->clGiven ?? 0),
        ];
    }

    private function lateMarks(int $empID, array $period): int
    {
        return (int) DB::table('emp_attendance_master')
            ->where('empID', $empID)
            ->where('status', 1)
            ->whereBetween('fromDate', [$period['from']->toDateString(), $period['to']->toDateString()])
            ->sum('lateMarks');
    }

    private function otherDeduction(int $empID, array $period): float
    {
        return (float) DB::table('emp_other_deduction')
            ->where('empID', $empID)
            ->where('status', 1)
            ->whereBetween('deductionDate', [$period['from']->toDateString(), $period['to']->toDateString()])
            ->sum('amount');
    }

    /**
     * Advance recovery for the month: the scheduled monthly return, capped by
     * what is still outstanding after every recorded return and voucher.
     *
     * @return array{amount: float, masterID: ?int}
     */
    private function advanceCutting(int $empID, Carbon $to): array
    {
        $masters = DB::table('adv_scheduling_master')
            ->where('empID', $empID)
            ->where('returnAmtPerMonth', '>', 0)
            ->where(function ($query) use ($to): void {
                $query->whereNull('fromDate')->orWhere('fromDate', '<', $to->toDateString());
            })
            ->orderByDesc('fromDate')
            ->orderByDesc('advSchedulingMasterID')
            ->get(['advSchedulingMasterID', 'advAmtTaken', 'returnAmtPerMonth']);

        if ($masters->isEmpty()) {
            return ['amount' => 0.0, 'masterID' => null];
        }

        $returned = (float) DB::table('adv_scheduling_details')
            ->where('empID', $empID)
            ->where('status', 1)
            ->sum('returningAmt');

        $returned += (float) DB::table('emp_adv_return_voucher')
            ->where('empID', $empID)
            ->where('status', 1)
            ->sum('voucherAmount');

        $outstanding = (float) $masters->sum(fn ($master) => (float) $master->advAmtTaken) - $returned;

        if ($outstanding <= 0) {
            return ['amount' => 0.0, 'masterID' => null];
        }

        $master = $masters->first();
        $amount = min((float) $master->returnAmtPerMonth, $outstanding);

        return [
            'amount' => max(0.0, $amount),
            'masterID' => (int) $master->advSchedulingMasterID,
        ];
    }

    private function closeAdvanceIfSettled(int $masterID): void
    {
        $master = DB::table('adv_scheduling_master')
            ->where('advSchedulingMasterID', $masterID)
            ->first(['advAmtTaken']);

        if (! $master) {
            return;
        }

        $returned = (float) DB::table('adv_scheduling_details')
            ->where('advSchedulingMasterID', $masterID)
            ->where('status', 1)
            ->sum('returningAmt');

        if ((float) $master->advAmtTaken - $returned > 0) {
            return;
        }

        DB::table('adv_scheduling_master')
            ->where('advSchedulingMasterID', $masterID)
            ->update([
                'status' => 0,
                'modifiedUser' => $this->userId,
                'modifiedDateTime' => now(),
            ]);
    }

    /**
     * Remaining casual leave above the 15-day allowance is paid when the
     * contract has reached its increment or renewal date.
     *
     * @return array{0: float, 1: float}
     */
    private function closingLeaveAdjustment(
        int $empID,
        EmpContractDetail $contract,
        array $period,
        float $clGiven,
        float $perDaySal,
    ): array {
        $pendingCl = (float) DB::table('leave_application_details')
            ->where('empID', $empID)
            ->where('status', 1)
            ->orderByDesc('leaveAppID')
            ->value('pendingCL');

        $incrementDate = $contract->incrementDate?->toDateString();
        $renewalDate = $contract->contractRenewalDate?->toDateString();
        $contractEndDate = ($incrementDate !== null && $period['to']->toDateString() >= $incrementDate)
            ? $incrementDate
            : $renewalDate;

        if ($contractEndDate === null || $period['to']->toDateString() > $contractEndDate || $pendingCl <= 15) {
            return [0.0, 0.0];
        }

        $days = max(0.0, $pendingCl + $clGiven - 15);

        return [round($days, 1), round($days * $perDaySal, 2)];
    }

    private function professionalTax(EmpSalary $salary, float $taxable, string $gender, int $month): float
    {
        if ((int) $salary->PT <= 0 || (int) $salary->salaryMode !== 1) {
            return 0.0;
        }

        if ($taxable < 7500) {
            $amount = 0;
        } elseif ($taxable < 10001 && $gender === '1') {
            $amount = 175;
        } elseif ($taxable < 25001 && $gender === '2') {
            $amount = 0;
        } else {
            $amount = 200;
        }

        // February is charged at the higher slab when the normal PT is 200.
        if ($month === 2 && $amount === 200) {
            $amount = 300;
        }

        return (float) $amount;
    }

    private function providentFund(EmpSalary $salary, float $taxable, float $basicPlusDa): float
    {
        if ((int) $salary->PF <= 0) {
            return 0.0;
        }

        $salaryMode = (int) $salary->salaryMode;

        if ($basicPlusDa > 8600 && $salaryMode === 1) {
            $capped = $basicPlusDa > 0 ? ($taxable * 1032) / $basicPlusDa : 0.0;

            if ($capped > 1032) {
                return 1032.0;
            }

            if ((float) $salary->totalSalAmt > 24999) {
                return $basicPlusDa > 0 ? round(($taxable * 1800) / $basicPlusDa) : 0.0;
            }

            return $basicPlusDa > 0 ? round(($taxable * 1032) / $basicPlusDa) : 0.0;
        }

        if ($basicPlusDa >= 15000 && $salaryMode === 1) {
            return 0.0;
        }

        if ($basicPlusDa < 8600 && $salaryMode === 1) {
            $amount = $basicPlusDa > 0 ? ($taxable * 600) / $basicPlusDa : 0.0;

            return $amount > 600 ? 600.0 : $amount;
        }

        return 0.0;
    }

    /**
     * @return array<string, mixed>
     */
    private function employeeSummary(MonthlySalaryTransaction $transaction): array
    {
        $employee = EmpMaster::query()
            ->where('empID', $transaction->empID)
            ->first(['empID', 'empCode', 'empFirstName', 'empLastName']);

        return [
            'empID' => $transaction->empID,
            'empCode' => $employee?->empCode,
            'employeeName' => trim(($employee?->empFirstName ?? '').' '.($employee?->empLastName ?? '')),
            'netSal' => (float) $transaction->netSal,
        ];
    }
}

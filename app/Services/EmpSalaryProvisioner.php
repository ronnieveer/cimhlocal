<?php

namespace App\Services;

use App\Models\EmpMaster;
use App\Models\EmpSalary;
use App\Models\SalaryMaster;
use App\Models\User;

/**
 * Keeps an employee's salary row in step with their employee record.
 *
 * chaitanya does this in application code, not with database triggers -
 * chaitanyadb carries no triggers at all - so it is done here in Laravel for the
 * same reason: a trigger would have to reimplement status mapping and totals in
 * SQL, and could not reach the SalaryMaster template through Eloquent.
 *
 * The template lives in salary_master, one active row per grade. An employee's own
 * salary row is seeded from their grade's template when they are added, and is
 * thereafter edited by hand on the Salary Master page - chaitanyadb's own data
 * shows employees on the same grade carrying very different amounts, so the
 * template is a starting point rather than a rule.
 */
class EmpSalaryProvisioner
{
    /**
     * Creates the employee's salary row if they do not have one, seeded from the
     * active template for their grade.
     *
     * Never overwrites an existing row: an employee who already has a salary has
     * been through this, and their amounts are theirs.
     */
    public function provision(EmpMaster $employee, ?User $user = null): ?EmpSalary
    {
        if ($this->salaryFor($employee)->exists()) {
            return null;
        }

        $gradeID = $this->gradeFor($employee);

        if ($gradeID === null) {
            // No grade posted yet, so there is no template to seed from. Creating a
            // zeroed row would invent a salary of nothing that then looks real, so
            // the salary is left to be created from the Salary Master page once a
            // grade exists.
            return null;
        }

        return $this->createFromTemplate($employee, $gradeID, $user);
    }

    /**
     * Mirrors the employee's active/inactive state onto their salary row.
     *
     * A salary that stays payable after the employee is made inactive is a much
     * easier mistake to miss than one that stops with them.
     */
    public function syncStatus(EmpMaster $employee, ?User $user = null): void
    {
        $employee->loadMissing('salary');

        foreach ($employee->salary as $salary) {
            $status = (int) $employee->status === EmpMaster::STATUS_ACTIVE
                ? EmpSalary::STATUS_ACTIVE
                : EmpSalary::STATUS_INACTIVE;

            if ((int) $salary->status === $status) {
                continue;
            }

            $salary->update([
                'status' => $status,
                'modifiedUser' => $user?->id,
                'modifiedDateTime' => now(),
            ]);
        }
    }

    /**
     * Re-points the salary row at the employee's current grade.
     *
     * Amounts are only re-seeded from the new grade's template when the row still
     * matches the old grade's template exactly - that is, when nobody has ever
     * edited it. A hand-negotiated salary is left completely alone: chaitanyadb
     * holds employees on one grade spanning 18285 to 56580 basic, and overwriting
     * that on a grade change would destroy the negotiation.
     */
    public function syncGrade(EmpMaster $employee, ?User $user = null): void
    {
        $gradeID = $this->gradeFor($employee);

        if ($gradeID === null) {
            return;
        }

        $employee->loadMissing('salary');

        foreach ($employee->salary as $salary) {
            if ((int) $salary->gradeID === $gradeID) {
                continue;
            }

            $oldGradeID = (int) $salary->gradeID;
            $untouched = $this->matchesTemplate($salary, $oldGradeID);

            $salary->update(array_merge(
                ['gradeID' => $gradeID],
                $untouched ? $this->templateAmounts($gradeID) : [],
                [
                    'modifiedUser' => $user?->id,
                    'modifiedDateTime' => now(),
                ]
            ));
        }
    }

    /** Seeds a salary row from the active template for the grade, or zeros if none. */
    private function createFromTemplate(EmpMaster $employee, int $gradeID, ?User $user): EmpSalary
    {
        return EmpSalary::create(array_merge(
            [
                'empID' => $employee->empID,
                'gradeID' => $gradeID,
                'PF' => 0,
                'PT' => 0,
                'ESI' => 0,
                'cut25' => 0,
                'LWF' => 0,
                'salaryMode' => 0,
                // A grade with no template still gets a row, seeded at zero, so the
                // employee appears on the Salary Master page and can be filled in
                // rather than being invisible until someone remembers to add them.
                'basicSalAmt' => 0,
                'DA' => 0,
                'CONV' => 0,
                'totalSalAmt' => 0,
                // A salary starts applying when the employee joins, so the first
                // row for an employee takes the joining date from their work
                // posting. Nullable on the column, so an employee with no joining
                // date yet simply gets none rather than a wrong one.
                'effectiveFrom' => $this->joiningDateFor($employee),
                'status' => (int) $employee->status === EmpMaster::STATUS_ACTIVE
                    ? EmpSalary::STATUS_ACTIVE
                    : EmpSalary::STATUS_INACTIVE,
                'createdUser' => $user?->id,
                'createdDateTime' => now(),
                'modifiedUser' => $user?->id,
                'modifiedDateTime' => now(),
            ],
            $this->templateAmounts($gradeID)
        ));
    }

    /**
     * The grade template's figures, or an empty set when the grade has no active
     * template - in which case the caller keeps whatever it already had.
     *
     * @return array<string, mixed>
     */
    private function templateAmounts(int $gradeID): array
    {
        $template = $this->template($gradeID);

        if ($template === null) {
            return [];
        }

        return [
            'basicSalAmt' => $template->basicSalAmt,
            'DA' => $template->DA,
            'CONV' => $template->CONV,
            'PF' => $template->PF,
            'PT' => $template->PT,
            'totalSalAmt' => $template->totalSalAmt,
        ];
    }

    /** True when the row's figures still equal its grade's template exactly. */
    private function matchesTemplate(EmpSalary $salary, int $gradeID): bool
    {
        $template = $this->template($gradeID);

        if ($template === null) {
            // Nothing to compare against, so treat the row as hand-set and leave it.
            return false;
        }

        return (float) $salary->basicSalAmt === (float) $template->basicSalAmt
            && (float) $salary->DA === (float) $template->DA
            && (float) $salary->CONV === (float) $template->CONV
            && (int) $salary->PF === (int) $template->PF
            && (int) $salary->PT === (int) $template->PT
            && (float) $salary->totalSalAmt === (float) $template->totalSalAmt;
    }

    private function template(int $gradeID): ?SalaryMaster
    {
        return SalaryMaster::query()
            ->where('gradeID', $gradeID)
            ->where('status', SalaryMaster::STATUS_ACTIVE)
            ->orderByDesc('salaryMasterID')
            ->first();
    }

    /** An employee's grade lives on their work posting, not on the master row. */
    private function gradeFor(EmpMaster $employee): ?int
    {
        $gradeID = $employee->workDetails()->value('gradeID');

        return $gradeID === null ? null : (int) $gradeID;
    }

    /** The same work posting carries the joining date a salary starts from. */
    private function joiningDateFor(EmpMaster $employee): ?string
    {
        $joiningDate = $employee->workDetails()->value('joiningDate');

        return $joiningDate ? substr((string) $joiningDate, 0, 10) : null;
    }

    private function salaryFor(EmpMaster $employee)
    {
        return EmpSalary::query()->where('empID', $employee->empID);
    }
}

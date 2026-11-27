<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every existing employee a salary row, seeded from their grade template.
 *
 * Employees added before this was wired could hold a grade in emp_work_details
 * with no emp_salary_master row at all, which left them invisible on the Salary
 * Master page until someone noticed and created one by hand.
 *
 * Seeded from salary_master for the employee's grade, exactly as the runtime
 * provisioner does, and only where no row exists - employees who already have a
 * salary keep their own figures untouched, including any hand-negotiated amount.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('salary_master') || ! Schema::hasTable('emp_salary_master')) {
            return;
        }

        $templates = DB::table('salary_master')
            ->where('status', 1)
            ->orderByDesc('salaryMasterID')
            ->get()
            ->groupBy('gradeID');

        $employees = DB::table('emp_work_details')
            ->whereNotNull('gradeID')
            ->orderBy('empID')
            ->get();

        foreach ($employees as $work) {
            $alreadyHasSalary = DB::table('emp_salary_master')->where('empID', $work->empID)->exists();

            if ($alreadyHasSalary) {
                continue;
            }

            $employeeStatus = DB::table('emp_master')->where('empID', $work->empID)->value('status');
            $template = $templates->get($work->gradeID)?->first();

            DB::table('emp_salary_master')->insert([
                'empID' => $work->empID,
                'gradeID' => $work->gradeID,
                // A grade with no active template seeds at zero rather than being
                // skipped, so the employee still shows up to be filled in.
                'basicSalAmt' => $template->basicSalAmt ?? 0,
                'DA' => $template->DA ?? 0,
                'CONV' => $template->CONV ?? 0,
                'PF' => $template->PF ?? 0,
                'PT' => $template->PT ?? 0,
                'ESI' => 0,
                'cut25' => 0,
                'LWF' => 0,
                'totalSalAmt' => $template->totalSalAmt ?? 0,
                'salaryMode' => 0,
                'effectiveFrom' => null,
                'status' => (int) $employeeStatus === 1 ? 1 : 0,
                'version' => 1,
                'createdUser' => null,
                'createdDateTime' => now(),
                'modifiedUser' => null,
                'modifiedDateTime' => null,
            ]);
        }
    }

    public function down(): void
    {
        // Rows created by this migration all carry effectiveFrom = NULL and
        // createdUser = NULL, which no hand-made row would, so they can be told
        // apart and removed without touching real salary data.
        DB::table('emp_salary_master')
            ->whereNull('effectiveFrom')
            ->whereNull('createdUser')
            ->delete();
    }
};

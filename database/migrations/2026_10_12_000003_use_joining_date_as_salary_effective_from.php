<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Points existing salary rows at the employee's joining date.
 *
 * effectiveFrom is meant to be the date a salary structure starts applying, which
 * for a first salary is the joining date. Two sets of rows do not reflect that:
 *
 *  - rows the earlier migration left as NULL, and
 *  - rows seeded with DATE(createdDateTime), which was a guess made before the
 *    joining-date rule existed.
 *
 * The second group is identified by effectiveFrom being exactly the row's own
 * creation date. That is the signature of the placeholder rather than of a date
 * anyone entered: four employees joined between 2016 and 2021 yet all four carry
 * the same 2026-09-23, which is simply when the demo data was entered. A genuine
 * hand-entered effective date does not land on the creation timestamp.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'UPDATE emp_salary_master s
                JOIN emp_work_details w ON w.empID = s.empID
             SET s.effectiveFrom = DATE(w.joiningDate)
            WHERE w.joiningDate IS NOT NULL
              AND ( s.effectiveFrom IS NULL
                 OR DATE(s.effectiveFrom) = DATE(s.createdDateTime) )'
        );
    }

    public function down(): void
    {
        // The placeholder cannot be reconstructed, so this only clears the values
        // that had no date at all before this migration ran.
        DB::table('emp_salary_master')->whereNull('effectiveFrom')->update(['effectiveFrom' => null]);
    }
};

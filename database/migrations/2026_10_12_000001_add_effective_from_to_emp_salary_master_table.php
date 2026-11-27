<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives the salary master a period to report on.
 *
 * Neither chaitanyadb nor cimhdb1 ever had one: salaryMode is payment mode
 * (bank/cash), contract_period holds renewal dates and work_period holds service
 * years - none of them say which month a salary structure applies to. Without
 * this the list can only be filtered by status, and any month/year report would
 * have been reporting on the wrong thing.
 *
 * effectiveFrom is nullable so an existing structure with no known start date is
 * still valid - it simply falls outside every month/year filter.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emp_salary_master', function (Blueprint $table) {
            $table->date('effectiveFrom')->nullable()->after('salaryMode');
            $table->index('effectiveFrom');
            $table->index(['effectiveFrom', 'status'], 'emp_salary_effective_status_index');
        });

        // Existing rows have no known start date. Backfilling them with the day
        // the record was created is the only defensible non-null guess, and it
        // keeps them inside a sensible report window instead of falling out of
        // every filter. Left to the user to correct where the real date differs.
        DB::table('emp_salary_master')
            ->whereNull('effectiveFrom')
            ->orderBy('empSalMasterID')
            ->each(function ($row) {
                DB::table('emp_salary_master')
                    ->where('empSalMasterID', $row->empSalMasterID)
                    ->update(['effectiveFrom' => DB::raw('DATE(createdDateTime)')]);
            });
    }

    public function down(): void
    {
        Schema::table('emp_salary_master', function (Blueprint $table) {
            $table->dropIndex('emp_salary_effective_status_index');
            $table->dropIndex(['effectiveFrom']);
            $table->dropColumn('effectiveFrom');
        });
    }
};

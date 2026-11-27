<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add emp_work_details.addCLflag so the Work tab can carry an employee-level
 * "Add CL" switch beside the joining date.
 *
 * This is a separate, employee-level setting from emp_contract_detail.addCLflag,
 * which stays per contract row. Defaults to 0 so existing work rows are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emp_work_details', function (Blueprint $table) {
            $table->tinyInteger('addCLflag')->default(0)->after('joiningDate');
        });
    }

    public function down(): void
    {
        Schema::table('emp_work_details', function (Blueprint $table) {
            $table->dropColumn('addCLflag');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add designation_master.addCLflag so every designation carries a default
 * "Add CL" setting. When a designation is picked on the Employee Master Work
 * tab, this value pre-fills emp_work_details.addCLflag; the employee-level
 * value stays editable.
 *
 * Defaults to 0 so existing designation rows keep their current behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designation_master', function (Blueprint $table) {
            $table->tinyInteger('addCLflag')->default(0)->after('departmentID');
        });
    }

    public function down(): void
    {
        Schema::table('designation_master', function (Blueprint $table) {
            $table->dropColumn('addCLflag');
        });
    }
};

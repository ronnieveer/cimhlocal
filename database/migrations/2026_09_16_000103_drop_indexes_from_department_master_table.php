<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (status, departmentName) left over
 * on the pre-existing department_master table.
 * Duplicate-name protection stays at the application layer via the
 * unique:department_master,departmentName validation rule.
 * Note: designation_master.departmentID references this table's PRIMARY key,
 * so the constraint is unaffected by this change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('department_master', function (Blueprint $table) {
            if (Schema::hasIndex('department_master', 'department_master_status_departmentname_index')) {
                $table->dropIndex('department_master_status_departmentname_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('department_master', function (Blueprint $table) {
            $table->index(['status', 'departmentName'], 'department_master_status_departmentname_index');
        });
    }
};

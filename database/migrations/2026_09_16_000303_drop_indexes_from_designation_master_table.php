<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (departmentID, status) left over
 * on the pre-existing designation_master table.
 * The composite index is the supporting index of the departmentID foreign key,
 * so it is dropped by first releasing the constraint and then re-creating it -
 * the engine always maintains a single-column backing index on departmentID for
 * foreign keys, which is required and kept. Duplicate designation-name
 * protection stays at the application layer (unique:designation_master,designationName).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('designation_master', 'designation_master_departmentid_status_index')) {
            return;
        }

        // Release the FK so its supporting composite index can be dropped
        Schema::table('designation_master', function (Blueprint $table) {
            $table->dropForeign('designation_master_departmentid_foreign');
            $table->dropIndex('designation_master_departmentid_status_index');
        });

        // Re-create the same constraint (InnoDB gives it a fresh single-column
        // backing index on departmentID, which the foreign key requires).
        Schema::table('designation_master', function (Blueprint $table) {
            $table->foreign('departmentID', 'designation_master_departmentid_foreign')
                ->references('departmentID')
                ->on('department_master')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('designation_master', function (Blueprint $table) {
            if (Schema::hasIndex('designation_master', 'designation_master_departmentid_foreign')) {
                $table->dropForeign('designation_master_departmentid_foreign');
            }
        });

        Schema::table('designation_master', function (Blueprint $table) {
            if (! Schema::hasIndex('designation_master', 'designation_master_departmentid_status_index')) {
                $table->index(['departmentID', 'status'], 'designation_master_departmentid_status_index');
            }
        });

        Schema::table('designation_master', function (Blueprint $table) {
            if (! Schema::hasIndex('designation_master', 'designation_master_departmentid_foreign')) {
                $table->foreign('departmentID', 'designation_master_departmentid_foreign')
                    ->references('departmentID')
                    ->on('department_master')
                    ->onDelete('restrict');
            }
        });
    }
};

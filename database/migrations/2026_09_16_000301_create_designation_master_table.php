<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Designation master - same shared soft-delete lifecycle (status 0/1/2) as the
 * other master tables, plus a foreign key to department_master (designations
 * belong to a department). The FK constraint name matches the legacy column
 * layout (designation_master_departmentid_foreign). Legacy table pre-exists in
 * cimhdb1 so creation is skipped when it is already present.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('designation_master')) {
            return;
        }

        Schema::create('designation_master', function (Blueprint $table) {
            $table->id('designationID');
            $table->string('designationName', 30);
            $table->unsignedBigInteger('departmentID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->foreign('departmentID')
                ->references('departmentID')
                ->on('department_master')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('designation_master');
    }
};

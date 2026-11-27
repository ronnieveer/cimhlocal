<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Department master - same shared soft-delete lifecycle (status 0/1/2) as the
 * other master tables. Legacy table pre-exists in cimhdb1 so creation is
 * skipped when it is already present.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('department_master')) {
            return;
        }

        Schema::create('department_master', function (Blueprint $table) {
            $table->id('departmentID');
            $table->string('departmentName', 30);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_master');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_work_details', function (Blueprint $table) {
            $table->id('empWorkDetailID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('centerID')->nullable();
            $table->unsignedBigInteger('companyMasterID')->nullable();
            $table->unsignedBigInteger('agencyID')->nullable();
            $table->unsignedBigInteger('gradeID')->nullable();
            $table->unsignedBigInteger('departmentID')->nullable();
            $table->unsignedBigInteger('designationID')->nullable();
            $table->date('joiningDate')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('centerID');
            $table->index('designationID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_work_details');
    }
};

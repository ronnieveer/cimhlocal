<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_application_details', function (Blueprint $table) {
            $table->id('leaveAppID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('leaveTypeID');
            $table->date('fromDate');
            $table->date('toDate');
            $table->unsignedInteger('totalLeaves')->default(0);
            $table->decimal('leaveDays', 4, 1)->default(0);
            $table->decimal('pendingCL', 4, 1)->default(0);
            $table->decimal('clGiven', 4, 1)->default(0);
            $table->decimal('noOfDays', 4, 1)->default(0);
            $table->string('remark', 100)->nullable();
            $table->decimal('lastContractPendingCL', 4, 1)->nullable();
            $table->unsignedInteger('lastContractPendingCLStatus')->nullable();
            $table->unsignedBigInteger('approvedBy')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('leaveTypeID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_application_details');
    }
};

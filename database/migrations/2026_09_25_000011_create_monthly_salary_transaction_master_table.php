<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_salary_transaction_master', function (Blueprint $table) {
            $table->id('salTransactionID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('empSalMasterID');
            $table->unsignedInteger('month')->nullable();
            $table->unsignedInteger('year')->nullable();
            $table->date('salaryDate');
            $table->date('salCreatedDate')->nullable();
            $table->unsignedInteger('monthDays')->default(0);
            $table->decimal('basicSalAmt', 10, 2)->default(0);
            $table->decimal('DA', 8, 2)->default(0);
            $table->decimal('CONV', 8, 2)->default(0);
            $table->decimal('totalLeaves', 4, 2)->default(0);
            $table->decimal('clGiven', 3, 1)->default(0);
            $table->decimal('workingDays', 3, 1)->default(0);
            $table->decimal('leaveDeduction', 10, 2)->default(0);
            $table->unsignedInteger('totalLateMarks')->default(0);
            $table->decimal('lateMarksDeduction', 8, 2)->default(0);
            $table->decimal('grossSal', 10, 2)->default(0);
            $table->decimal('PFAmt', 6, 2)->default(0);
            $table->decimal('PTAmt', 6, 2)->default(0);
            $table->decimal('esic', 10, 2)->default(0);
            $table->decimal('AdvCuttingAmt', 8, 2)->default(0);
            $table->decimal('AutoAdvCuttingAmt', 8, 2)->default(0);
            $table->decimal('otherDeduction', 8, 2)->default(0);
            $table->unsignedInteger('LWF')->default(0);
            $table->decimal('remainingCLAdd', 3, 1)->default(0);
            $table->decimal('CLDaySal', 10, 2)->default(0);
            $table->decimal('extraCash', 10, 2)->default(0);
            $table->decimal('netSal', 10, 2)->default(0);
            $table->date('arrielsFrmDT')->nullable();
            $table->date('arrielsToDT')->nullable();
            $table->decimal('arrielsDays', 5, 2)->nullable();
            $table->decimal('finalArrielsDays', 5, 2)->nullable();
            $table->decimal('arrielPerDaySalAmt', 10, 2)->nullable();
            $table->decimal('finalArrielAmt', 10, 2)->nullable();
            $table->unsignedInteger('salarystatus')->default(0);
            $table->string('salaryRemaks', 300)->nullable();
            $table->unsignedInteger('remarkStatus')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('empSalMasterID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_salary_transaction_master');
    }
};

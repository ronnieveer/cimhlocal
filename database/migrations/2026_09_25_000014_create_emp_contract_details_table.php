<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_contract_details', function (Blueprint $table) {
            $table->id('empContractDetailID');
            $table->unsignedBigInteger('empID');
            $table->date('contractDate');
            $table->unsignedInteger('contractType')->nullable();
            $table->date('contractStartDate');
            $table->date('contractEndDate');
            $table->date('incrementDate')->nullable();
            $table->tinyInteger('isIncrement')->default(0);
            $table->date('contractRenewalDate')->nullable();
            $table->unsignedInteger('probationPeriod')->default(0);
            $table->unsignedInteger('monthYear')->default(0);
            $table->text('remark')->nullable();
            $table->tinyInteger('addCLflag')->default(0);
            $table->tinyInteger('allowCL')->default(0);
            $table->date('lastWorkingDate')->nullable();
            $table->tinyInteger('isContinueContract')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_contract_details');
    }
};

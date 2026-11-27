<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_other_deduction', function (Blueprint $table) {
            $table->id('otherDeductionID');
            $table->unsignedBigInteger('empID');
            $table->date('deductionDate');
            $table->decimal('amount', 8, 2)->default(0);
            $table->text('remark')->nullable();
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
        Schema::dropIfExists('emp_other_deduction');
    }
};

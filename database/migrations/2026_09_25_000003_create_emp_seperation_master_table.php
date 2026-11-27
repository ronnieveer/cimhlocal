<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_seperation_master', function (Blueprint $table) {
            $table->id('empSeperationID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('contractDetailD')->nullable();
            $table->decimal('totalSalary', 10, 2)->default(0);
            $table->decimal('percentage', 3, 1)->default(0);
            $table->decimal('amountCharged', 10, 2)->default(0);
            $table->unsignedInteger('isSettled')->default(0);
            $table->text('remarks')->nullable();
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
        Schema::dropIfExists('emp_seperation_master');
    }
};

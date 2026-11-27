<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_salary_remarks', function (Blueprint $table) {
            $table->id('empSalRemarksID');
            $table->unsignedBigInteger('empID');
            $table->date('date')->nullable();
            $table->string('month', 2);
            $table->string('year', 4);
            $table->string('remarks', 150);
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
        Schema::dropIfExists('emp_salary_remarks');
    }
};

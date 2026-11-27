<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_master', function (Blueprint $table) {
            $table->id('salaryMasterID');
            $table->unsignedBigInteger('gradeID');
            $table->decimal('basicSalAmt', 10, 2)->default(0);
            $table->decimal('DA', 6, 2)->default(0);
            $table->decimal('CONV', 6, 2)->default(0);
            $table->unsignedInteger('PF')->default(0);
            $table->unsignedInteger('PT')->default(0);
            $table->decimal('totalSalAmt', 10, 2)->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('gradeID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_master');
    }
};

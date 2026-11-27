<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_pf_details', function (Blueprint $table) {
            $table->id('empPFDetailID');
            $table->unsignedBigInteger('empID');
            $table->string('UANNo', 16)->nullable();
            $table->date('PFEnrollmentDate')->nullable();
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
        Schema::dropIfExists('emp_pf_details');
    }
};

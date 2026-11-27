<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_attendance_details', function (Blueprint $table) {
            $table->id('attandanceID');
            $table->unsignedBigInteger('empID');
            $table->date('date');
            $table->string('InTime')->nullable();
            $table->string('OutTime')->nullable();
            $table->unsignedInteger('isLate')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_attendance_details');
    }
};

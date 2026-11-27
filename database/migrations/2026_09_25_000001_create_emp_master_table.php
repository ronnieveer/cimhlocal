<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_master', function (Blueprint $table) {
            $table->id('empID');
            $table->string('empCode', 8);
            $table->string('empFirstName', 20);
            $table->string('empLastName', 20);
            $table->string('empFatherName', 20);
            $table->string('empMotherName', 20)->nullable();
            $table->string('gender', 1);
            $table->unsignedInteger('marritalStatus');
            $table->date('dateOfBirth');
            $table->date('dateOfMarriage')->nullable();
            $table->string('spouseName', 20)->nullable();
            $table->string('bloodGroup', 3);
            $table->string('adharNo', 15)->nullable();
            $table->string('panNo', 10)->nullable();
            $table->unsignedInteger('qualification')->nullable();
            $table->string('drivingLicenseNo', 15)->nullable();
            $table->unsignedInteger('residentType');
            $table->unsignedInteger('agencyemp')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_master');
    }
};

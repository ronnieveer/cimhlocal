<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_education_details', function (Blueprint $table) {
            $table->id('empEduDetailID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('educationTypeID');
            $table->string('instituteName', 100)->nullable();
            $table->string('location', 50)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('educationTypeID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_education_details');
    }
};

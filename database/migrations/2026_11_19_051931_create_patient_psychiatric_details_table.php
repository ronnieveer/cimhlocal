<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_psychiatric_details', function (Blueprint $table) {
            $table->id('psychiatricDetailID');
            $table->unsignedBigInteger('psyDataPatientID');
            $table->text('doctorName');
            $table->tinyInteger('durationOfIllness')->default(0);
            $table->tinyInteger('monthYear')->default(0);
            $table->text('currentSymptoms');
            $table->text('diagnosis');
            $table->date('examinedDate');
            $table->string('examinedTime', 20)->nullable();
            $table->tinyInteger('AMPM')->default(0);
            $table->text('psyDataRemarks')->nullable();
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('psyDataPatientID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_psychiatric_details');
    }
};

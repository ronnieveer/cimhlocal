<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_discharge_summary')) {
            Schema::create('patient_discharge_summary', function (Blueprint $table) {
                $table->unsignedBigInteger('dischargeSummaryID')->autoIncrement()->primary();
                $table->unsignedBigInteger('admissionID');
                $table->string('RegNo', 20)->nullable();
                $table->unsignedBigInteger('patientID');
                $table->date('admdate')->nullable();
                $table->time('admTime')->nullable();
                $table->date('dischargeSummaryDate');
                $table->time('dischargeTime')->nullable();
                $table->unsignedBigInteger('consultant')->nullable();
                $table->unsignedBigInteger('empID')->nullable();
                $table->integer('patientAge')->nullable();
                $table->text('symptoms')->nullable();
                $table->text('finalDiagnosis')->nullable();
                $table->text('treatmentGiven')->nullable();
                $table->text('responseTowardsTreatment')->nullable();
                $table->text('axis1')->nullable();
                $table->text('axis2')->nullable();
                $table->text('axis3')->nullable();
                $table->text('axis4')->nullable();
                $table->text('axis5')->nullable();
                $table->text('rxGiven')->nullable();
                $table->text('conditionAtTimeOfDcharge')->nullable();
                $table->text('adviceOfDcharge')->nullable();
                $table->text('investigationReports')->nullable();
                $table->text('drReference')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_discharge_summary');
    }
};

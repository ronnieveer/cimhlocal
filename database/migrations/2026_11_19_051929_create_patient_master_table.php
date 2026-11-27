<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_master', function (Blueprint $table) {
            $table->id('patientID');
            $table->unsignedBigInteger('AccountCenterID')->default(0);
            $table->string('registrationNo', 10)->default('');
            $table->string('srno', 15)->nullable();
            $table->string('hospNo', 20)->nullable();
            $table->date('firstAdmissionDate')->nullable();
            $table->text('titlePrefix')->nullable();
            $table->string('firstName', 50)->nullable();
            $table->string('middleName', 50)->nullable();
            $table->string('surname', 50)->nullable();
            $table->date('patientDOB')->nullable();
            $table->integer('patientAge')->nullable();
            $table->string('patientGender', 20)->nullable();
            $table->string('patientMarritalStatus', 30)->nullable();
            $table->string('currentCountry', 50)->nullable();
            $table->string('currentState', 50)->nullable();
            $table->string('currentCity', 50)->nullable();
            $table->string('patientBloodGroup', 10)->nullable();
            $table->text('permanentAddress')->nullable();
            $table->text('currentAddress')->nullable();
            $table->string('permanentPincode', 10)->nullable();
            $table->string('currentPincode', 10)->nullable();
            $table->unsignedBigInteger('permanentContactType1')->nullable();
            $table->text('permanentContact1')->nullable();
            $table->unsignedBigInteger('permanentContactType2')->nullable();
            $table->text('permanentContact2')->nullable();
            $table->string('patientEmailID', 300)->nullable();
            $table->tinyInteger('contactMethod')->default(0);
            $table->unsignedBigInteger('patientEduQualification')->nullable();
            $table->string('patientOccupation', 50)->nullable();
            $table->tinyInteger('patientFlag')->default(0);
            $table->text('flagRemarks')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('AccountCenterID');
            $table->index('firstName');
            $table->index('surname');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_master');
    }
};

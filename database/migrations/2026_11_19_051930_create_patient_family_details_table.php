<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_family_details', function (Blueprint $table) {
            $table->id('patientFamilyDetailID');
            $table->unsignedBigInteger('patientID');
            $table->text('titlePrefix1')->nullable();
            $table->text('personName');
            $table->text('contactNo')->nullable();
            $table->text('contactNo1')->nullable();
            $table->tinyInteger('contactPriority')->default(0);
            $table->unsignedBigInteger('famRelationID');
            $table->text('famAddress');
            $table->string('famCity', 50)->nullable();
            $table->integer('famPincode')->nullable();
            $table->string('famState', 50)->nullable();
            $table->string('famCountry', 50)->nullable();
            $table->string('famMobileNo', 100)->nullable();
            $table->string('famPhoneResi', 100)->nullable();
            $table->string('famPhoneOffice', 100)->nullable();
            $table->string('famEmailID', 150)->nullable();
            $table->string('famFirstName', 50)->nullable();
            $table->string('famFatherName', 50)->nullable();
            $table->string('famSurname', 50)->nullable();
            $table->unsignedBigInteger('famContactType1')->nullable();
            $table->unsignedBigInteger('famContactNo1')->nullable();
            $table->unsignedBigInteger('famContactType2')->nullable();
            $table->unsignedBigInteger('famContactNo2')->nullable();
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('patientID');
            $table->index('famRelationID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_family_details');
    }
};

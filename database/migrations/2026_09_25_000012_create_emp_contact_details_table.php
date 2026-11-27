<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_contact_details', function (Blueprint $table) {
            $table->id('empContactDetailID');
            $table->unsignedBigInteger('empID');
            $table->bigInteger('mobNo1')->nullable();
            $table->bigInteger('mobNo2')->nullable();
            $table->unsignedBigInteger('residenceNo1')->nullable();
            $table->string('emailID1', 50)->nullable();
            $table->unsignedBigInteger('stateID')->nullable();
            $table->string('city', 30)->nullable();
            $table->text('currentAddress')->nullable();
            $table->text('permanentAddress')->nullable();
            $table->unsignedInteger('currentPincode')->nullable();
            $table->unsignedInteger('permanentPincode')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('stateID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_contact_details');
    }
};

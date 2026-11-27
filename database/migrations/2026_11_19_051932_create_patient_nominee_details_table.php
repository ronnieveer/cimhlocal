<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_nominee_details', function (Blueprint $table) {
            $table->id('nomineeDetailsID');
            $table->unsignedBigInteger('nomineePatientID');
            $table->text('nomineeName');
            $table->unsignedBigInteger('relationID');
            $table->text('nomineeAddress');
            $table->unsignedBigInteger('nomineeMobNo')->nullable();
            $table->tinyInteger('nomineePriority')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('nomineePatientID');
            $table->index('relationID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_nominee_details');
    }
};

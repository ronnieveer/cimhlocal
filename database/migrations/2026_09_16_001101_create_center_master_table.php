<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('center_master')) {
            return;
        }

        Schema::create('center_master', function (Blueprint $table) {
            $table->id('centerID');
            $table->string('centerName', 60);
            $table->unsignedBigInteger('locationID')->nullable();
            $table->unsignedBigInteger('companyMasterID')->nullable();
            $table->integer('maxCapacity')->nullable();
            $table->text('centerAddr')->nullable();
            $table->integer('centerPincode')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('center_master');
    }
};

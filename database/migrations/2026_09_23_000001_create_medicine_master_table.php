<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_master', function (Blueprint $table) {
            $table->id('medicineMasterID');
            $table->unsignedBigInteger('medicineCategoryID')->nullable();
            $table->unsignedBigInteger('medicineTypeID')->nullable();
            $table->string('medicineName', 100);
            $table->string('medicineVolume', 20)->nullable();
            $table->string('medicinePackage', 20)->nullable();
            $table->unsignedInteger('medicineQty')->default(0);
            $table->decimal('medicineRate', 10, 2)->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('medicineCategoryID');
            $table->index('medicineTypeID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_master');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_family_details', function (Blueprint $table) {
            $table->id('familyDetailID');
            $table->unsignedBigInteger('empID');
            $table->string('personFullName', 50);
            $table->unsignedBigInteger('relationID');
            $table->text('address')->nullable();
            $table->unsignedBigInteger('mobileNo')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('relationID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_family_details');
    }
};

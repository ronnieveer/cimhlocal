<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agency_master', function (Blueprint $table) {
            $table->id('agencyID');
            $table->string('agencyName', 100);
            $table->string('agencyAddress', 200);
            $table->string('city', 50);
            $table->integer('pincode')->nullable();
            $table->string('contactPersonName', 100);
            $table->string('contactPersonDesignation', 100);
            $table->string('contactPersonPhone1', 15)->nullable();
            $table->string('contactPersonPhone2', 15)->nullable();
            $table->string('contactPersonEmail', 100)->nullable();
            $table->string('bankName', 100)->nullable();
            $table->string('branchname', 50)->nullable();
            $table->string('accno', 50)->nullable();
            $table->string('ifsccode', 25)->nullable();
            $table->string('panno', 25)->nullable();
            $table->string('adharno', 20)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agency_master');
    }
};

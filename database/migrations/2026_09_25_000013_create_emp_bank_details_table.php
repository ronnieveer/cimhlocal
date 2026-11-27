<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_bank_details', function (Blueprint $table) {
            $table->id('empBankDetailID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('bankName');
            $table->string('bankBranch', 100)->nullable();
            $table->string('IFSCCode', 15)->nullable();
            $table->string('bankAccNo', 20)->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empID');
            $table->index('bankName');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_bank_details');
    }
};

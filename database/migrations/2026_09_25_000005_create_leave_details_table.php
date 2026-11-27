<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_details', function (Blueprint $table) {
            $table->id('leaveDetailID');
            $table->unsignedBigInteger('leaveAppID');
            $table->unsignedBigInteger('empID');
            $table->unsignedBigInteger('leaveTypeID');
            $table->date('leaveDate');
            $table->decimal('leaveDay', 4, 1)->default(0);
            $table->decimal('CLGiven', 4, 1)->default(0);
            $table->decimal('noOfDay', 4, 1)->default(0);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('leaveAppID');
            $table->index('empID');
            $table->index('leaveTypeID');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_details');
    }
};

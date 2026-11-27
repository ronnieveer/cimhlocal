<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_leaves')) {
            Schema::create('patient_leaves', function (Blueprint $table) {
                $table->unsignedBigInteger('patientLeaveID')->autoIncrement()->primary();
                $table->unsignedBigInteger('patientID');
                $table->string('shiftTo', 60);
                $table->date('fromDate');
                $table->date('toDate');
                $table->text('remark')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_leaves');
    }
};

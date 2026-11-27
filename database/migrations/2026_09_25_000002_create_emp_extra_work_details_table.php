<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emp_extra_work_details', function (Blueprint $table) {
            $table->id('empextraworkid');
            $table->unsignedBigInteger('empid');
            $table->unsignedBigInteger('centerid');
            $table->unsignedInteger('month');
            $table->unsignedInteger('year');
            $table->decimal('grosssal', 10, 2)->default(0);
            $table->decimal('extraworkdays', 10, 2)->default(0);
            $table->decimal('extraworkamount', 10, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->index('empid');
            $table->index('centerid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emp_extra_work_details');
    }
};

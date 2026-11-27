<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('adv_scheduling_master')) {
            Schema::create('adv_scheduling_master', function (Blueprint $table) {
                $table->unsignedBigInteger('advSchedulingMasterID')->autoIncrement()->primary();
                $table->unsignedBigInteger('empID');
                $table->decimal('advAmtTaken', 12, 2)->default(0);
                $table->date('advAmtTakenDate')->nullable();
                $table->decimal('returnAmtPerMonth', 12, 2)->default(0);
                $table->date('fromDate')->nullable();
                $table->date('toDate')->nullable();
                $table->date('revisedDate')->nullable();
                $table->text('remark')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('adv_scheduling_details')) {
            Schema::create('adv_scheduling_details', function (Blueprint $table) {
                $table->unsignedBigInteger('advSchedulingDetailID')->autoIncrement()->primary();
                $table->unsignedBigInteger('advSchedulingMasterID');
                $table->unsignedBigInteger('empID');
                $table->unsignedBigInteger('referenceID')->nullable();
                $table->decimal('returningAmt', 12, 2)->default(0);
                $table->date('transactionDate')->nullable();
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
        Schema::dropIfExists('adv_scheduling_details');
        Schema::dropIfExists('adv_scheduling_master');
    }
};

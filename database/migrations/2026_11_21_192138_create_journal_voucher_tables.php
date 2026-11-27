<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jvtype_master')) {
            Schema::create('jvtype_master', function (Blueprint $table) {
                $table->unsignedBigInteger('jvTypeID')->autoIncrement()->primary();
                $table->string('jvTypeName', 60);
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('journal_voucher_header')) {
            Schema::create('journal_voucher_header', function (Blueprint $table) {
                $table->unsignedBigInteger('jvID')->autoIncrement()->primary();
                $table->string('jvNo', 20)->nullable();
                $table->date('jvDate');
                $table->unsignedBigInteger('jvTypeID');
                $table->decimal('outstandingAmt', 12, 2)->default(0);
                $table->decimal('jvAmount', 12, 2)->default(0);
                $table->text('remark')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('journal_voucher_detail')) {
            Schema::create('journal_voucher_detail', function (Blueprint $table) {
                $table->unsignedBigInteger('jvDetailID')->autoIncrement()->primary();
                $table->unsignedBigInteger('jvID');
                $table->unsignedBigInteger('patientID');
                $table->unsignedBigInteger('receiptTypeID');
                $table->tinyInteger('drcrnote')->default(1);
                $table->decimal('amount', 12, 2)->default(0);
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
        Schema::dropIfExists('journal_voucher_detail');
        Schema::dropIfExists('journal_voucher_header');
        Schema::dropIfExists('jvtype_master');
    }
};

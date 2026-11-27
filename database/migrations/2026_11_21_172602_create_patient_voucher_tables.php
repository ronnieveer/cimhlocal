<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_voucher_master')) {
            Schema::create('patient_voucher_master', function (Blueprint $table) {
                $table->unsignedBigInteger('voucherMasterID')->autoIncrement()->primary();
                $table->unsignedBigInteger('accountCenterID')->default(1);
                $table->unsignedBigInteger('patientVoucherNo')->default(0);
                $table->tinyInteger('singleMultiVoucherFlag')->default(1);
                $table->unsignedBigInteger('accountMasterID')->nullable();
                $table->unsignedBigInteger('centerID');
                $table->unsignedBigInteger('voucherTypeID');
                $table->date('voucherDate');
                $table->string('voucherTime', 10)->nullable();
                $table->unsignedBigInteger('patientID')->nullable();
                $table->unsignedBigInteger('payReceiveFlag')->default(1);
                $table->decimal('payReceiveAmt', 12, 2)->default(0);
                $table->decimal('TotalAmount', 12, 2)->default(0);
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('patient_voucher_detail')) {
            Schema::create('patient_voucher_detail', function (Blueprint $table) {
                $table->unsignedBigInteger('voucherDetailID')->autoIncrement()->primary();
                $table->unsignedBigInteger('voucherMasterID');
                $table->unsignedBigInteger('voucherParticularID');
                $table->text('voucherNarration')->nullable();
                $table->decimal('voucherAmount', 12, 2)->default(0);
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
        Schema::dropIfExists('patient_voucher_detail');
        Schema::dropIfExists('patient_voucher_master');
    }
};

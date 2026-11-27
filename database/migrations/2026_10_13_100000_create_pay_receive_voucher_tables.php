<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pay_voucher_master', function (Blueprint $table) {
            $table->id('payID');
            $table->unsignedBigInteger('accountCenterID');
            $table->string('voucherNo', 10)->nullable();
            $table->date('voucherDate');
            $table->unsignedBigInteger('payrecVoucherTypeID')->nullable();
            $table->unsignedTinyInteger('isVehicleVoucher')->default(0);
            $table->string('vehicleNo', 20)->nullable();
            $table->string('accountGroup', 10)->nullable();
            $table->unsignedBigInteger('accountID')->nullable();
            $table->unsignedTinyInteger('cashBankFlag')->default(1);
            $table->text('billNo')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('narration', 100)->nullable();
            $table->unsignedBigInteger('bankID')->nullable();
            $table->string('chequeNo', 15)->nullable();
            $table->date('chequeDate')->nullable();
            $table->unsignedTinyInteger('isRTGS')->default(0);
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });

        Schema::create('receive_voucher_master', function (Blueprint $table) {
            $table->id('receiveID');
            $table->date('receiveDate');
            $table->unsignedBigInteger('payrecVoucherTypeID')->nullable();
            $table->unsignedTinyInteger('isVehicleVoucher')->default(0);
            $table->string('vehicleNo', 20)->nullable();
            $table->string('accountGroup', 10)->nullable();
            $table->unsignedBigInteger('accountID')->nullable();
            $table->unsignedTinyInteger('cashBankFlag')->default(1);
            $table->text('billNo')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('narration', 50)->nullable();
            $table->unsignedBigInteger('bankID')->nullable();
            $table->string('chequeNo', 15)->nullable();
            $table->date('chequeDate')->nullable();
            $table->unsignedBigInteger('accountCenterID');
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receive_voucher_master');
        Schema::dropIfExists('pay_voucher_master');
    }
};

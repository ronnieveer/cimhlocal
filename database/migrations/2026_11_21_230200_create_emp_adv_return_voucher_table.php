<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('emp_adv_return_voucher')) {
            Schema::create('emp_adv_return_voucher', function (Blueprint $table) {
                $table->unsignedBigInteger('advReturnVoucherID')->autoIncrement()->primary();
                $table->unsignedBigInteger('empID');
                $table->date('voucherDate');
                $table->tinyInteger('paymentType')->default(1);
                $table->string('bankName', 100)->nullable();
                $table->string('chequeNo', 20)->nullable();
                $table->date('chequeDate')->nullable();
                $table->decimal('voucherAmount', 12, 2)->default(0);
                $table->text('remarks')->nullable();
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
        Schema::dropIfExists('emp_adv_return_voucher');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('patient_receipt_header')) {
            Schema::create('patient_receipt_header', function (Blueprint $table) {
                $table->unsignedBigInteger('receiptID')->autoIncrement()->primary();
                $table->unsignedBigInteger('accountCenterID')->default(1);
                $table->unsignedBigInteger('receiptSeq')->default(0);
                $table->string('receiptNoOld', 20)->nullable();
                $table->string('receiptNo', 20)->nullable();
                $table->date('receiptDate');
                $table->unsignedBigInteger('patientID')->nullable();
                $table->string('patientFamName', 100)->nullable();
                $table->unsignedBigInteger('centerID');
                $table->tinyInteger('billTypeFlag')->default(1);
                $table->unsignedBigInteger('paymentTypeID')->default(1);
                $table->string('referenceNo', 50)->nullable();
                $table->date('referenceDate')->nullable();
                $table->string('bankName', 100)->nullable();
                $table->string('branchName', 100)->nullable();
                $table->decimal('totalAmount', 12, 2)->default(0);
                $table->tinyInteger('status')->default(1);
                $table->unsignedInteger('version')->default(1);
                $table->unsignedBigInteger('createdUser')->default(1);
                $table->dateTime('createdDateTime');
                $table->unsignedBigInteger('modifiedUser')->default(1);
                $table->dateTime('modifiedDateTime')->nullable();
            });
        }

        if (! Schema::hasTable('patient_receipt_detail')) {
            Schema::create('patient_receipt_detail', function (Blueprint $table) {
                $table->unsignedBigInteger('receiptDetailID')->autoIncrement()->primary();
                $table->unsignedBigInteger('receiptID');
                $table->unsignedBigInteger('receiptType')->default(1);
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
        Schema::dropIfExists('patient_receipt_detail');
        Schema::dropIfExists('patient_receipt_header');
    }
};

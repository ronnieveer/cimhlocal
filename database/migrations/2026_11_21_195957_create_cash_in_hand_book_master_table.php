<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_in_hand_book_master')) {
            Schema::create('cash_in_hand_book_master', function (Blueprint $table) {
                $table->unsignedBigInteger('transactionID')->autoIncrement()->primary();
                $table->unsignedBigInteger('voucherID')->nullable();
                $table->unsignedBigInteger('accesscenterID')->default(1);
                $table->date('transactionDate');
                $table->tinyInteger('payreceiveflag')->default(1);
                $table->unsignedBigInteger('voucherParticularID')->nullable();
                $table->unsignedBigInteger('accountID')->nullable();
                $table->unsignedBigInteger('centerID')->nullable();
                $table->text('narration')->nullable();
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
        Schema::dropIfExists('cash_in_hand_book_master');
    }
};

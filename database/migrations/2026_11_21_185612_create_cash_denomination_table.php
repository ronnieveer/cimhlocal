<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cash_denomination_master')) {
            Schema::create('cash_denomination_master', function (Blueprint $table) {
                $table->unsignedBigInteger('cashDenominationID')->autoIncrement()->primary();
                $table->tinyInteger('denominationType')->default(1);
                $table->date('denominationDate');
                $table->decimal('openingBal', 12, 2)->default(0);
                $table->decimal('closingBal', 12, 2)->default(0);
                $table->integer('qty2000')->default(0);
                $table->integer('qty1000')->default(0);
                $table->integer('qty500')->default(0);
                $table->integer('qty200')->default(0);
                $table->integer('qty100')->default(0);
                $table->integer('qty50')->default(0);
                $table->integer('qty20')->default(0);
                $table->integer('qty10')->default(0);
                $table->integer('qty5')->default(0);
                $table->decimal('amt2000', 12, 2)->default(0);
                $table->decimal('amt1000', 12, 2)->default(0);
                $table->decimal('amt500', 12, 2)->default(0);
                $table->decimal('amt200', 12, 2)->default(0);
                $table->decimal('amt100', 12, 2)->default(0);
                $table->decimal('amt50', 12, 2)->default(0);
                $table->decimal('amt20', 12, 2)->default(0);
                $table->decimal('amt10', 12, 2)->default(0);
                $table->decimal('amt5', 12, 2)->default(0);
                $table->decimal('amtCoins', 12, 2)->default(0);
                $table->decimal('totalAmount', 12, 2)->default(0);
                $table->decimal('cashInHand', 12, 2)->default(0);
                $table->decimal('amountReceived', 12, 2)->default(0);
                $table->unsignedBigInteger('accountCenterID')->default(1);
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
        Schema::dropIfExists('cash_denomination_master');
    }
};

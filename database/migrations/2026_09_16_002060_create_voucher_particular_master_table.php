<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voucher particular master - shared soft-delete lifecycle (status 0/1/2)
 * as the other master tables. Holds the voucher particular name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voucher_particular_master', function (Blueprint $table) {
            $table->id('voucherParticularID');
            $table->string('voucherParticularName', 30);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_particular_master');
    }
};

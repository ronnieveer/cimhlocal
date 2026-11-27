<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voucher type master - same shared soft-delete lifecycle (status 0/1/2) as
 * the other master tables. Brand-new table (no legacy equivalent).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('voucher_type_master')) {
            return;
        }

        Schema::create('voucher_type_master', function (Blueprint $table) {
            $table->id('voucherTypeID');
            $table->string('voucherTypeName', 30);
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
        Schema::dropIfExists('voucher_type_master');
    }
};

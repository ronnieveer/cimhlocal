<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Widen voucherParticularName to 100 to match the Chaitanya source
 * (voucher_particulars_master.voucherParticularName varchar(100)). The
 * longest migrated source value is 32 characters, which previously would
 * have been silently truncated by the varchar(30) column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_particular_master', function (Blueprint $table) {
            $table->string('voucherParticularName', 100)->change();
        });
    }

    public function down(): void
    {
        Schema::table('voucher_particular_master', function (Blueprint $table) {
            $table->string('voucherParticularName', 30)->change();
        });
    }
};

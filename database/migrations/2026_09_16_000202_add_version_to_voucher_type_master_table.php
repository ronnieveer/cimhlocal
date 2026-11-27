<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optimistic concurrency for voucher_type_master edits, mirroring city_master.
 * version is incremented by the server on every real change and used in the
 * conditional UPDATE (WHERE voucherTypeID = ? AND version = ?) so a stale
 * client can never silently overwrite a newer edit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('voucher_type_master', 'version')) {
            Schema::table('voucher_type_master', function (Blueprint $table) {
                $table->unsignedInteger('version')->default(1)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('voucher_type_master', 'version')) {
            Schema::table('voucher_type_master', function (Blueprint $table) {
                $table->dropColumn('version');
            });
        }
    }
};

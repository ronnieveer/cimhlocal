<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optimistic concurrency for country_master edits.
 *
 * version is incremented by the server on every real change and used in the
 * conditional UPDATE (WHERE countryID = ? AND version = ?) so a stale client
 * can never silently overwrite a newer edit. It is server-controlled and is
 * NOT mass-assignable from the client.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('country_master', 'version')) {
            Schema::table('country_master', function (Blueprint $table) {
                $table->unsignedInteger('version')->default(1)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('country_master', 'version')) {
            Schema::table('country_master', function (Blueprint $table) {
                $table->dropColumn('version');
            });
        }
    }
};

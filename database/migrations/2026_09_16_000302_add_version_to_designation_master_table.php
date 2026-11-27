<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optimistic concurrency for designation_master edits, mirroring city_master.
 * version is incremented by the server on every real change and used in the
 * conditional UPDATE (WHERE designationID = ? AND version = ?) so a stale
 * client can never silently overwrite a newer edit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('designation_master', 'version')) {
            Schema::table('designation_master', function (Blueprint $table) {
                $table->unsignedInteger('version')->default(1)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('designation_master', 'version')) {
            Schema::table('designation_master', function (Blueprint $table) {
                $table->dropColumn('version');
            });
        }
    }
};

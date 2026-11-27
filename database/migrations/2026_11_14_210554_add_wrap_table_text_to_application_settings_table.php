<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Global "wrap long cell text" preference for the native CIMH tables.
 *
 * OFF (default) keeps every row single-line with an ellipsis so rows stay
 * compact; ON lets overflowing values wrap onto multiple lines so the full
 * value is visible.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('application_settings')) {
            return;
        }

        if (Schema::hasColumn('application_settings', 'wrapTableText')) {
            return;
        }

        Schema::table('application_settings', function (Blueprint $table) {
            $table->boolean('wrapTableText')->default(false)->after('backupFolderPath');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('application_settings')) {
            return;
        }

        if (! Schema::hasColumn('application_settings', 'wrapTableText')) {
            return;
        }

        Schema::table('application_settings', function (Blueprint $table) {
            $table->dropColumn('wrapTableText');
        });
    }
};

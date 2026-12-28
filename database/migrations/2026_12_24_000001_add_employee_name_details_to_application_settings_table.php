<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Administrator-chosen detail shown underneath the employee name in the
 * Employee Master table. Defaults to the employee code.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('application_settings')) {
            return;
        }

        if (Schema::hasColumn('application_settings', 'empNameDetail')) {
            return;
        }

        Schema::table('application_settings', function (Blueprint $table) {
            $table->string('empNameDetail', 20)->default('code')->after('wrapTableText');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('application_settings')) {
            return;
        }

        if (! Schema::hasColumn('application_settings', 'empNameDetail')) {
            return;
        }

        Schema::table('application_settings', function (Blueprint $table) {
            $table->dropColumn('empNameDetail');
        });
    }
};

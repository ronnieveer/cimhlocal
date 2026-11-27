<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The create migration declared unique(countryName) + index(status), but the
 * table pre-existed in cimhdb1 (Schema::hasTable guard) so those indexes were
 * never applied. No duplicate country names exist, so the unique constraint
 * can be added safely now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('country_master', function (Blueprint $table) {
            if (! Schema::hasIndex('country_master', 'country_master_countryname_unique')) {
                $table->unique('countryName');
            }

            if (! Schema::hasIndex('country_master', 'country_master_status_index')) {
                $table->index('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('country_master', function (Blueprint $table) {
            if (Schema::hasIndex('country_master', 'country_master_countryname_unique')) {
                $table->dropUnique('country_master_countryname_unique');
            }

            if (Schema::hasIndex('country_master', 'country_master_status_index')) {
                $table->dropIndex('country_master_status_index');
            }
        });
    }
};

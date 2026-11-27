<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. The earlier add-index migration (2026_09_12_000003) was created by
 * mistake; this drops every non-primary index from country_master:
 *   - country_master_countryname_unique      (unique countryName)
 *   - country_master_status_index            (status)
 *   - country_master_status_countryname_index (status, countryName) [manual]
 * Duplicate-name protection stays at the application layer via the
 * unique:country_master,countryName validation rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('country_master', function (Blueprint $table) {
            if (Schema::hasIndex('country_master', 'country_master_countryname_unique')) {
                $table->dropUnique('country_master_countryname_unique');
            }

            if (Schema::hasIndex('country_master', 'country_master_status_index')) {
                $table->dropIndex('country_master_status_index');
            }

            if (Schema::hasIndex('country_master', 'country_master_status_countryname_index')) {
                $table->dropIndex('country_master_status_countryname_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('country_master', function (Blueprint $table) {
            $table->index('status', 'country_master_status_index');
            $table->index(['status', 'countryName'], 'country_master_status_countryname_index');
            $table->unique('countryName', 'country_master_countryname_unique');
        });
    }
};

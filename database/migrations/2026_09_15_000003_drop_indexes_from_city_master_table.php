<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (status, cityName) that was left
 * over on the pre-existing city_master table.
 * Duplicate-name protection stays at the application layer via the
 * unique:city_master,cityName validation rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('city_master', function (Blueprint $table) {
            if (Schema::hasIndex('city_master', 'city_master_status_cityname_index')) {
                $table->dropIndex('city_master_status_cityname_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('city_master', function (Blueprint $table) {
            $table->index(['status', 'cityName'], 'city_master_status_cityname_index');
        });
    }
};

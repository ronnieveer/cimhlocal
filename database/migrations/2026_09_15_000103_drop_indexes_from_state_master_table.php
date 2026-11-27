<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (status, stateName) that was left
 * over on the pre-existing state_master table.
 * Duplicate-name protection stays at the application layer via the
 * unique:state_master,stateName validation rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('state_master', function (Blueprint $table) {
            if (Schema::hasIndex('state_master', 'state_master_status_statename_index')) {
                $table->dropIndex('state_master_status_statename_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('state_master', function (Blueprint $table) {
            $table->index(['status', 'stateName'], 'state_master_status_statename_index');
        });
    }
};

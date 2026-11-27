<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (stateID, status) left over on the
 * pre-existing location_master table.
 * The composite index is the supporting index of the stateID foreign key, so it
 * is dropped by first releasing the constraint and then re-creating it - the
 * engine always maintains a single-column backing index on stateID for foreign
 * keys, which is required and kept. Duplicate location-name protection stays at
 * the application layer (unique:location_master,locationName).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('location_master', 'location_master_stateid_status_index')) {
            return;
        }

        // Release the FK so its supporting composite index can be dropped
        Schema::table('location_master', function (Blueprint $table) {
            $table->dropForeign('location_master_stateid_foreign');
            $table->dropIndex('location_master_stateid_status_index');
        });

        // Re-create the same constraint (InnoDB gives it a fresh single-column
        // backing index on stateID, which the foreign key requires).
        Schema::table('location_master', function (Blueprint $table) {
            $table->foreign('stateID', 'location_master_stateid_foreign')
                ->references('stateID')
                ->on('state_master')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::table('location_master', function (Blueprint $table) {
            if (Schema::hasIndex('location_master', 'location_master_stateid_foreign')) {
                $table->dropForeign('location_master_stateid_foreign');
            }
        });

        Schema::table('location_master', function (Blueprint $table) {
            if (! Schema::hasIndex('location_master', 'location_master_stateid_status_index')) {
                $table->index(['stateID', 'status'], 'location_master_stateid_status_index');
            }
        });

        Schema::table('location_master', function (Blueprint $table) {
            if (! Schema::hasIndex('location_master', 'location_master_stateid_foreign')) {
                $table->foreign('stateID', 'location_master_stateid_foreign')
                    ->references('stateID')
                    ->on('state_master')
                    ->onDelete('restrict');
            }
        });
    }
};

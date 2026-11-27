<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Location master - same shared soft-delete lifecycle (status 0/1/2) as the
 * other master tables, plus a foreign key to state_master (locations belong to
 * a state). The FK constraint name matches the legacy column/constraint layout
 * (location_master_stateid_foreign). Legacy table pre-exists in cimhdb1 so
 * creation is skipped when it is already present.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('location_master')) {
            return;
        }

        Schema::create('location_master', function (Blueprint $table) {
            $table->id('locationID');
            $table->string('locationName', 30);
            $table->unsignedBigInteger('stateID');
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();

            $table->foreign('stateID')
                ->references('stateID')
                ->on('state_master')
                ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_master');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Country master - mirrors chaitanya's country_master business table while
 * keeping the shared soft-delete lifecycle (status 0/1/2) used across the
 * authorization tables: rows are never removed, only re-flagged.
 */
return new class extends Migration
{
    public function up(): void
    {
        // The table was pre-existing in cimhdb1 (imported from chaitanya with
        // live data), so creation is skipped when it is already present.
        if (Schema::hasTable('country_master')) {
            return;
        }

        Schema::create('country_master', function (Blueprint $table) {
            $table->id('countryID');
            $table->string('countryName', 100);
            $table->tinyInteger('status')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->timestamp('modifiedDateTime')->nullable();

            $table->unique('countryName');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('country_master');
    }
};

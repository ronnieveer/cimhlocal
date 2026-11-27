<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Relation master - same shared soft-delete lifecycle (status 0/1/2) as the
 * other master tables. Legacy table pre-exists in cimhdb1 so creation is
 * skipped when it is already present.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('relation_master')) {
            return;
        }

        Schema::create('relation_master', function (Blueprint $table) {
            $table->id('relationID');
            $table->string('relationName', 30);
            $table->tinyInteger('status')->default(1);
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('createdUser')->nullable();
            $table->dateTime('createdDateTime')->nullable();
            $table->unsignedBigInteger('modifiedUser')->nullable();
            $table->dateTime('modifiedDateTime')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relation_master');
    }
};

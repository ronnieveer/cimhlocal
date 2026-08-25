<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional page description per menu (max 1000 chars, newlines preserved).
 * Surfaced as the (i) hover tooltip on the corresponding page header.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_master', function (Blueprint $table) {
            $table->text('description')->nullable()->after('hrefAction');
        });
    }

    public function down(): void
    {
        Schema::table('menu_master', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};

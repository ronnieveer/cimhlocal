<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional section heading for top-level menus - rendered above the menu
 * group in the sidebar. Empty = no heading shown.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_master', function (Blueprint $table) {
            $table->string('headingName', 60)->nullable()->after('menuName');
        });
    }

    public function down(): void
    {
        Schema::table('menu_master', function (Blueprint $table) {
            $table->dropColumn('headingName');
        });
    }
};

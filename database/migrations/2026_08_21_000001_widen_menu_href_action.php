<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Widen menu_master.hrefAction so external links (documentation URLs) and
 * router path links fit. The column previously held only short route names.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_master', function (Blueprint $table) {
            $table->string('hrefAction', 255)->default('')->change();
        });
    }

    public function down(): void
    {
        Schema::table('menu_master', function (Blueprint $table) {
            $table->string('hrefAction', 100)->default('')->change();
        });
    }
};

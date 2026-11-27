<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('center_master', 'version')) {
            Schema::table('center_master', function (Blueprint $table) {
                $table->unsignedInteger('version')->default(1)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('center_master', 'version')) {
            Schema::table('center_master', function (Blueprint $table) {
                $table->dropColumn('version');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Main center per user: the primary center among the user's center access
 * list. Nullable - a user may have no centers assigned at all.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('main_center_id')->nullable()->after('role_id');

            $table->foreign('main_center_id')
                ->references('centerID')
                ->on('center_master')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['main_center_id']);
            $table->dropColumn('main_center_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (status, gradeName) that was left
 * over on the pre-existing grade_master table.
 * Duplicate-name protection stays at the application layer via the
 * unique:grade_master,gradeName validation rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grade_master', function (Blueprint $table) {
            if (Schema::hasIndex('grade_master', 'grade_master_status_gradename_index')) {
                $table->dropIndex('grade_master_status_gradename_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('grade_master', function (Blueprint $table) {
            $table->index(['status', 'gradeName'], 'grade_master_status_gradename_index');
        });
    }
};

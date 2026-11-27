<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (status, leaveTypeName) that was
 * left over on the pre-existing leavetype_master table.
 * Duplicate-name protection stays at the application layer via the
 * unique:leavetype_master,leaveTypeName validation rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leavetype_master', function (Blueprint $table) {
            if (Schema::hasIndex('leavetype_master', 'leavetype_master_status_leavetypename_index')) {
                $table->dropIndex('leavetype_master_status_leavetypename_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leavetype_master', function (Blueprint $table) {
            $table->index(['status', 'leaveTypeName'], 'leavetype_master_status_leavetypename_index');
        });
    }
};

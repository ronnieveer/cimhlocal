<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per project rule, master tables must not carry indexes beyond the PRIMARY
 * key. This drops the legacy composite index (status, relationName) left over
 * on the pre-existing relation_master table. Duplicate relation-name
 * protection stays at the application layer (unique:validation).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('relation_master', 'relation_master_status_relationname_index')) {
            return;
        }

        Schema::table('relation_master', function (Blueprint $table) {
            $table->dropIndex('relation_master_status_relationname_index');
        });
    }

    public function down(): void
    {
        Schema::table('relation_master', function (Blueprint $table) {
            if (! Schema::hasIndex('relation_master', 'relation_master_status_relationname_index')) {
                $table->index(['status', 'relationName'], 'relation_master_status_relationname_index');
            }
        });
    }
};

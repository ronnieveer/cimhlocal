<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('doctype_master', 'doctype_master_status_doctypename_index')) {
            return;
        }

        Schema::table('doctype_master', function (Blueprint $table) {
            $table->dropIndex('doctype_master_status_doctypename_index');
        });
    }

    public function down(): void
    {
        Schema::table('doctype_master', function (Blueprint $table) {
            if (! Schema::hasIndex('doctype_master', 'doctype_master_status_doctypename_index')) {
                $table->index(['status', 'docTypeName'], 'doctype_master_status_doctypename_index');
            }
        });
    }
};

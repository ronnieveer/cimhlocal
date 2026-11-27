<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('titleprefix_master', 'titleprefix_master_status_titlename_index')) {
            return;
        }

        Schema::table('titleprefix_master', function (Blueprint $table) {
            $table->dropIndex('titleprefix_master_status_titlename_index');
        });
    }

    public function down(): void
    {
        Schema::table('titleprefix_master', function (Blueprint $table) {
            if (! Schema::hasIndex('titleprefix_master', 'titleprefix_master_status_titlename_index')) {
                $table->index(['status', 'titleName'], 'titleprefix_master_status_titlename_index');
            }
        });
    }
};

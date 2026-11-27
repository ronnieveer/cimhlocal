<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('center_master', 'center_master_locationid_index')) {
            Schema::table('center_master', function (Blueprint $table) {
                $table->dropIndex('center_master_locationid_index');
            });
        }

        if (Schema::hasIndex('center_master', 'center_master_status_index')) {
            Schema::table('center_master', function (Blueprint $table) {
                $table->dropIndex('center_master_status_index');
            });
        }
    }

    public function down(): void
    {
        Schema::table('center_master', function (Blueprint $table) {
            if (! Schema::hasIndex('center_master', 'center_master_locationid_index')) {
                $table->index('locationID', 'center_master_locationid_index');
            }
            if (! Schema::hasIndex('center_master', 'center_master_status_index')) {
                $table->index('status', 'center_master_status_index');
            }
        });
    }
};

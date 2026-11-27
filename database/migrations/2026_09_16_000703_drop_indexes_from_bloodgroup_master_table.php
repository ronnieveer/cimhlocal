<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('bloodgroup_master', 'bloodgroup_master_status_bloodgroupname_index')) {
            return;
        }

        Schema::table('bloodgroup_master', function (Blueprint $table) {
            $table->dropIndex('bloodgroup_master_status_bloodgroupname_index');
        });
    }

    public function down(): void
    {
        Schema::table('bloodgroup_master', function (Blueprint $table) {
            if (! Schema::hasIndex('bloodgroup_master', 'bloodgroup_master_status_bloodgroupname_index')) {
                $table->index(['status', 'bloodGroupName'], 'bloodgroup_master_status_bloodgroupname_index');
            }
        });
    }
};

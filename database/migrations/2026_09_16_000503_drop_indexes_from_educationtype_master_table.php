<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('educationtype_master', 'educationtype_master_status_educationtypename_index')) {
            return;
        }

        Schema::table('educationtype_master', function (Blueprint $table) {
            $table->dropIndex('educationtype_master_status_educationtypename_index');
        });
    }

    public function down(): void
    {
        Schema::table('educationtype_master', function (Blueprint $table) {
            if (! Schema::hasIndex('educationtype_master', 'educationtype_master_status_educationtypename_index')) {
                $table->index(['status', 'educationTypeName'], 'educationtype_master_status_educationtypename_index');
            }
        });
    }
};

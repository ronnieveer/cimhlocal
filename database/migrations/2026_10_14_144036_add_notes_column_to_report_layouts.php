<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_layouts', function (Blueprint $table) {
            $table->text('headerText')->nullable()->after('branchName');
            $table->text('footerText')->nullable()->after('headerText');
        });
    }

    public function down(): void
    {
        Schema::table('report_layouts', function (Blueprint $table) {
            $table->dropColumn(['headerText', 'footerText']);
        });
    }
};

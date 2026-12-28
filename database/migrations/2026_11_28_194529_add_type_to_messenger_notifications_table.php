<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Distinguish @mention alerts from regular message notifications without
     * duplicating the notification row for the same message recipient.
     */
    public function up(): void
    {
        Schema::table('messenger_notifications', function (Blueprint $table): void {
            $table->string('type', 32)->default('message')->after('channel');
            $table->index(['app_user_id', 'type', 'status'], 'msgr_notif_user_type_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('messenger_notifications', function (Blueprint $table): void {
            $table->dropIndex('msgr_notif_user_type_status_idx');
            $table->dropColumn('type');
        });
    }
};

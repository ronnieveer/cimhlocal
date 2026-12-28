<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('messenger_conversations', function (Blueprint $table): void {
            if (! Schema::hasColumn('messenger_conversations', 'message_retention_days')) {
                $table->unsignedSmallInteger('message_retention_days')->nullable()->after('retention_policy_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messenger_conversations', function (Blueprint $table): void {
            if (Schema::hasColumn('messenger_conversations', 'message_retention_days')) {
                $table->dropColumn('message_retention_days');
            }
        });
    }
};

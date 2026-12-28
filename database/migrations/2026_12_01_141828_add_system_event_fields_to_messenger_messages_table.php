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
        Schema::table('messenger_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('messenger_messages', 'type')) {
                $table->string('type', 32)->default('user')->after('sender_user_id');
            }

            if (! Schema::hasColumn('messenger_messages', 'metadata')) {
                $table->json('metadata')->nullable()->after('mentions');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messenger_messages', function (Blueprint $table): void {
            if (Schema::hasColumn('messenger_messages', 'metadata')) {
                $table->dropColumn('metadata');
            }

            if (Schema::hasColumn('messenger_messages', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};

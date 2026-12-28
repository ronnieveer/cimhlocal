<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mention targets are resolved when a message is sent so the thread can
     * highlight them and the notification job does not have to re-parse the
     * body on every delivery.
     */
    public function up(): void
    {
        Schema::table('messenger_messages', function (Blueprint $table): void {
            $table->json('mentions')->nullable()->after('search_vector');
        });
    }

    public function down(): void
    {
        Schema::table('messenger_messages', function (Blueprint $table): void {
            $table->dropColumn('mentions');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * User-scoped notifications raised by application events such as task
     * assignment/completion, reminders, scheduled activities and maintenance.
     */
    public function up(): void
    {
        Schema::create('system_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 32)->default('system');
            $table->string('title', 255);
            $table->text('message')->nullable();
            $table->string('action_url', 512)->nullable();
            $table->dateTime('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at'], 'sys_notif_user_read_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_notifications');
    }
};

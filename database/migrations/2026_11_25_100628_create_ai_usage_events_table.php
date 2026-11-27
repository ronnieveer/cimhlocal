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
        Schema::create('ai_usage_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->string('provider', 40);
            $table->string('model', 120)->nullable();
            $table->string('prompt_version', 60)->nullable();
            $table->string('route_type', 30);
            $table->string('cache_status', 20)->default('miss');
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->unsignedInteger('queued_ms')->nullable();
            $table->boolean('success')->default(true);
            $table->string('error_type', 80)->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['user_id', 'created_at']);
            $table->index(['provider', 'created_at']);
            $table->index(['model', 'created_at']);
            $table->index(['route_type', 'created_at']);
            $table->index(['cache_status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_usage_events');
    }
};

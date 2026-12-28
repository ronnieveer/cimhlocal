<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive messenger governance tables.
     */
    public function up(): void
    {
        Schema::create('messenger_sync_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('operation', 128);
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->smallInteger('attempts')->default(0);
            $table->dateTime('next_attempt_at')->nullable();
            $table->string('last_error_code', 64)->nullable();
            $this->auditColumns($table);
            $table->index(['status', 'next_attempt_at'], 'msgr_sync_status_next_idx');
            $table->index(['subject_type', 'subject_id'], 'msgr_sync_subject_idx');
        });

        Schema::create('messenger_deletion_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('app_user_id');
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->enum('requested_by', ['user', 'admin', 'legal', 'system']);
            $table->enum('status', ['pending', 'in_progress', 'completed', 'failed', 'partial']);
            $table->dateTime('delete_requested_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('proof_ref', 128)->nullable();
            $this->auditColumns($table);
            $table->index(['status', 'delete_requested_at'], 'msgr_del_status_req_idx');
            $table->index('app_user_id', 'msgr_del_app_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_deletion_requests');
        Schema::dropIfExists('messenger_sync_jobs');
    }

    private function auditColumns(Blueprint $table): void
    {
        $table->unsignedBigInteger('createdUser')->nullable();
        $table->dateTime('createdDateTime')->nullable();
        $table->unsignedBigInteger('modifiedUser')->nullable();
        $table->dateTime('modifiedDateTime')->nullable();
    }
};

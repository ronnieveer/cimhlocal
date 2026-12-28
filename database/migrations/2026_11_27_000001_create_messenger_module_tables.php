<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the native messenger tables without touching any legacy table.
     */
    public function up(): void
    {
        Schema::create('messenger_retention_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 128)->unique('msgr_ret_policy_name_uq');
            $table->enum('applies_to_type', ['dm', 'group', 'saved', 'ticket', 'all'])->default('all');
            $table->unsignedInteger('message_retention_days')->default(0);
            $table->unsignedInteger('attachment_retention_days')->default(0);
            $table->unsignedInteger('revision_retention_days')->default(0);
            $table->boolean('delete_on_conversation_delete')->default(true);
            $table->boolean('legal_hold')->default(false);
            $table->unsignedInteger('backup_delete_after_days')->default(0);
            $this->auditColumns($table);
            $table->index(['applies_to_type', 'legal_hold'], 'msgr_ret_policy_scope_idx');
        });

        Schema::create('messenger_conversations', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['dm', 'group', 'saved', 'ticket']);
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('avatar_path', 512)->nullable();
            $table->tinyInteger('status')->default(1)->comment('0 deleted, 1 active, 2 archived');
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->unsignedBigInteger('saved_owner_key')->nullable();
            $table->string('ticket_reference', 64)->nullable();
            $table->foreignId('retention_policy_id')->nullable()->constrained('messenger_retention_policies')->nullOnDelete();
            $table->dateTime('last_message_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $this->auditColumns($table);
            $table->unique('saved_owner_key', 'msgr_conv_saved_owner_uq');
            $table->index(['type', 'status', 'last_message_at'], 'msgr_conv_type_status_idx');
            $table->index(['owner_user_id', 'status'], 'msgr_conv_owner_idx');
            $table->index('ticket_reference', 'msgr_conv_ticket_idx');
        });

        Schema::create('messenger_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->unsignedBigInteger('app_user_id');
            $table->enum('role', ['owner', 'admin', 'moderator', 'member'])->default('member');
            $table->tinyInteger('status')->default(1)->comment('0 removed, 1 active, 2 left, 3 invited');
            $table->dateTime('joined_at')->nullable();
            $table->dateTime('left_at')->nullable();
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->unsignedInteger('version')->default(1);
            $this->auditColumns($table);
            $table->unique(['conversation_id', 'app_user_id'], 'msgr_part_conv_user_uq');
            $table->index(['app_user_id', 'status'], 'msgr_part_user_status_idx');
            $table->index(['conversation_id', 'role'], 'msgr_part_conv_role_idx');
        });

        Schema::create('messenger_group_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->enum('role', ['owner', 'admin', 'moderator', 'member']);
            $table->string('permission_key', 64);
            $table->boolean('allowed')->default(true);
            $this->auditColumns($table);
            $table->unique(['conversation_id', 'role', 'permission_key'], 'msgr_perm_conv_role_key_uq');
            $table->index('permission_key', 'msgr_perm_key_idx');
        });

        Schema::create('messenger_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->unsignedBigInteger('sender_user_id');
            $table->text('body')->nullable();
            $table->foreignId('reply_to_message_id')->nullable()->constrained('messenger_messages')->nullOnDelete();
            $table->foreignId('forwarded_from_message_id')->nullable()->constrained('messenger_messages')->nullOnDelete();
            $table->enum('visibility', ['public', 'internal'])->default('public');
            $table->tinyInteger('status')->default(1)->comment('1 sent, 2 edited, 3 deleted');
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('edited_at')->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->string('client_request_id', 36)->nullable();
            $table->text('search_vector')->nullable();
            $this->auditColumns($table);
            $table->unique(['conversation_id', 'client_request_id'], 'msgr_msg_client_req_uq');
            $table->index(['conversation_id', 'id'], 'msgr_msg_conv_id_idx');
            $table->index(['sender_user_id', 'createdDateTime'], 'msgr_msg_sender_date_idx');
            $table->index(['status', 'createdDateTime'], 'msgr_msg_status_date_idx');
            $table->index(['visibility', 'createdDateTime'], 'msgr_msg_visibility_date_idx');
            $table->fullText('search_vector', 'msgr_msg_search_ft');
        });

        Schema::create('messenger_message_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('messenger_messages')->cascadeOnDelete();
            $table->text('body')->nullable();
            $table->unsignedInteger('version');
            $table->unsignedBigInteger('edited_by')->nullable();
            $this->auditColumns($table);
            $table->unique(['message_id', 'version'], 'msgr_rev_msg_version_uq');
            $table->index('createdDateTime', 'msgr_rev_date_idx');
        });

        Schema::create('messenger_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->nullable()->constrained('messenger_messages')->nullOnDelete();
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->unsignedBigInteger('uploader_user_id');
            $table->string('storage_disk', 32)->default('messenger');
            $table->string('storage_path', 512);
            $table->string('original_filename', 255)->nullable();
            $table->string('mime_type', 128);
            $table->string('extension', 16);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->enum('kind', ['image', 'document', 'audio', 'video', 'other'])->default('other');
            $table->char('checksum', 64)->nullable();
            $table->tinyInteger('status')->default(1)->comment('1 pending, 2 attached, 3 deleted, 4 missing');
            $table->unsignedInteger('version')->default(1);
            $this->auditColumns($table);
            $table->unique('storage_path', 'msgr_att_path_uq');
            $table->index(['conversation_id', 'id'], 'msgr_att_conv_id_idx');
            $table->index('message_id', 'msgr_att_msg_idx');
            $table->index(['status', 'createdDateTime'], 'msgr_att_status_date_idx');
            $table->index('kind', 'msgr_att_kind_idx');
        });

        Schema::create('messenger_message_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('messenger_messages')->cascadeOnDelete();
            $table->unsignedBigInteger('app_user_id');
            $table->string('emoji', 32);
            $this->auditColumns($table);
            $table->unique(['message_id', 'app_user_id', 'emoji'], 'msgr_react_msg_user_emoji_uq');
            $table->index(['message_id', 'emoji'], 'msgr_react_msg_emoji_idx');
        });

        Schema::create('messenger_pinned_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->foreignId('message_id')->constrained('messenger_messages')->cascadeOnDelete();
            $table->unsignedBigInteger('app_user_id');
            $this->auditColumns($table);
            $table->unique(['conversation_id', 'message_id', 'app_user_id'], 'msgr_pin_conv_msg_user_uq');
            $table->index(['app_user_id', 'conversation_id'], 'msgr_pin_user_conv_idx');
        });

        Schema::create('messenger_read_states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->unsignedBigInteger('app_user_id');
            $table->foreignId('last_read_message_id')->nullable()->constrained('messenger_messages')->nullOnDelete();
            $table->dateTime('last_read_at')->nullable();
            $table->unsignedInteger('unread_count')->default(0);
            $this->auditColumns($table);
            $table->unique(['conversation_id', 'app_user_id'], 'msgr_read_conv_user_uq');
            $table->index(['app_user_id', 'unread_count'], 'msgr_read_user_unread_idx');
        });

        Schema::create('messenger_user_preferences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('app_user_id');
            $table->unsignedBigInteger('conversation_id')->default(0);
            $table->string('preference_key', 64);
            $table->json('value')->nullable();
            $this->auditColumns($table);
            $table->unique(['app_user_id', 'conversation_id', 'preference_key'], 'messenger_pref_unique');
            $table->index('app_user_id', 'msgr_pref_user_idx');
        });

        Schema::create('messenger_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('app_user_id');
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('messenger_messages')->cascadeOnDelete();
            $table->enum('channel', ['in_app', 'realtime'])->default('in_app');
            $table->tinyInteger('status')->default(1)->comment('1 pending, 2 sent, 3 read, 4 failed');
            $table->dateTime('read_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $this->auditColumns($table);
            $table->index(['app_user_id', 'status', 'createdDateTime'], 'msgr_notif_user_status_idx');
            $table->index(['conversation_id', 'message_id'], 'msgr_notif_conv_msg_idx');
        });

        Schema::create('messenger_ticket_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('messenger_conversations')->cascadeOnDelete();
            $table->string('ticket_reference', 64)->unique('msgr_ticket_ref_uq');
            $table->string('subject', 255)->nullable();
            $table->tinyInteger('status')->default(1);
            $this->auditColumns($table);
            $table->index('conversation_id', 'msgr_ticket_conv_idx');
            $table->index('status', 'msgr_ticket_status_idx');
        });

        Schema::create('messenger_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('action', 128);
            $table->string('subject_type', 64)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->enum('result', ['success', 'failure', 'denied', 'partial'])->default('success');
            $table->string('error_code', 64)->nullable();
            $table->json('context')->nullable();
            $table->dateTime('createdDateTime');
            $table->index(['actor_user_id', 'createdDateTime'], 'msgr_audit_actor_date_idx');
            $table->index(['action', 'createdDateTime'], 'msgr_audit_action_date_idx');
            $table->index(['subject_type', 'subject_id'], 'msgr_audit_subject_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_audit_logs');
        Schema::dropIfExists('messenger_ticket_links');
        Schema::dropIfExists('messenger_notifications');
        Schema::dropIfExists('messenger_user_preferences');
        Schema::dropIfExists('messenger_read_states');
        Schema::dropIfExists('messenger_pinned_messages');
        Schema::dropIfExists('messenger_message_reactions');
        Schema::dropIfExists('messenger_attachments');
        Schema::dropIfExists('messenger_message_revisions');
        Schema::dropIfExists('messenger_messages');
        Schema::dropIfExists('messenger_group_permissions');
        Schema::dropIfExists('messenger_participants');
        Schema::dropIfExists('messenger_conversations');
        Schema::dropIfExists('messenger_retention_policies');
    }

    private function auditColumns(Blueprint $table): void
    {
        $table->unsignedBigInteger('createdUser')->nullable();
        $table->dateTime('createdDateTime')->nullable();
        $table->unsignedBigInteger('modifiedUser')->nullable();
        $table->dateTime('modifiedDateTime')->nullable();
    }
};

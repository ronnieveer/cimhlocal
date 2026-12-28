<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MessengerDemoDataSeeder extends Seeder
{
    use SeedsDemoData;
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedAll();
    }

    /** @return array<string,int> */
    public function seedAll(): array
    {
        $results = [];
        foreach ($this->tableHandlers() as $key => $handler) {
            $results[$key] = $this->{$handler}();
        }

        return $results;
    }

    /** @return array<string,string> */
    public function tableHandlers(): array
    {
        return [
            'messenger_conversations' => 'seedConversations',
            'messenger_participants' => 'seedParticipants',
            'messenger_messages' => 'seedMessages',
            'messenger_read_states' => 'seedReadStates',
            'messenger_notifications' => 'seedNotifications',
            'messenger_user_preferences' => 'seedUserPreferences',
            'messenger_attachments' => 'seedAttachments',
            'messenger_message_reactions' => 'seedReactions',
            'messenger_pinned_messages' => 'seedPinnedMessages',
            'messenger_message_revisions' => 'seedRevisions',
            'messenger_audit_logs' => 'seedAuditLogs',
            'messenger_ticket_links' => 'seedTicketLinks',
            'messenger_group_permissions' => 'seedGroupPermissions',
            'messenger_retention_policies' => 'seedRetentionPolicies',
            'messenger_deletion_requests' => 'seedDeletionRequests',
            'messenger_sync_jobs' => 'seedSyncJobs',
        ];
    }

    private function ctx(): array
    {
        $now = now();

        return ['now' => $now, 'userId' => DB::table('users')->value('id') ?? 1];
    }

    public function seedConversations(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_conversations', 'id', [['id' => 1, 'type' => 'direct', 'name' => 'Demo Conversation', 'created_by' => $c['userId'], 'is_archived' => 0, 'last_message_at' => $c['now']]], $c['now']);
    }

    public function seedParticipants(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_participants', 'id', [['id' => 1, 'conversation_id' => 1, 'user_id' => $c['userId'], 'role' => 'owner', 'is_muted' => 0, 'is_pinned' => 0, 'joined_at' => $c['now']]], $c['now']);
    }

    public function seedMessages(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_messages', 'id', [['id' => 1, 'conversation_id' => 1, 'sender_id' => $c['userId'], 'type' => 'text', 'body' => 'Demo message', 'is_system' => 0, 'is_edited' => 0]], $c['now']);
    }

    public function seedReadStates(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_read_states', 'id', [['id' => 1, 'conversation_id' => 1, 'user_id' => $c['userId'], 'last_read_message_id' => 1, 'last_read_at' => $c['now']]], $c['now']);
    }

    public function seedNotifications(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_notifications', 'id', [['id' => 1, 'user_id' => $c['userId'], 'conversation_id' => 1, 'message_id' => 1, 'type' => 'message', 'title' => 'Demo', 'body' => 'Demo notification', 'is_read' => 0]], $c['now']);
    }

    public function seedUserPreferences(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_user_preferences', 'id', [['id' => 1, 'user_id' => $c['userId'], 'sound_enabled' => 1, 'desktop_notifications_enabled' => 1, 'email_notifications_enabled' => 0]], $c['now']);
    }

    public function seedAttachments(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_attachments', 'id', [['id' => 1, 'message_id' => 1, 'disk' => 'local', 'path' => 'demo/demo.txt', 'original_name' => 'demo.txt', 'mime' => 'text/plain', 'size' => 4]], $c['now']);
    }

    public function seedReactions(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_message_reactions', 'id', [['id' => 1, 'message_id' => 1, 'user_id' => $c['userId'], 'reaction' => '??']], $c['now']);
    }

    public function seedPinnedMessages(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_pinned_messages', 'id', [['id' => 1, 'conversation_id' => 1, 'message_id' => 1, 'pinned_by' => $c['userId']]], $c['now']);
    }

    public function seedRevisions(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_message_revisions', 'id', [['id' => 1, 'message_id' => 1, 'editor_id' => $c['userId'], 'old_body' => 'Old demo', 'new_body' => 'Demo message']], $c['now']);
    }

    public function seedAuditLogs(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_audit_logs', 'id', [['id' => 1, 'conversation_id' => 1, 'message_id' => 1, 'actor_id' => $c['userId'], 'action' => 'seed.demo', 'metadata' => json_encode(['demo' => true])]], $c['now']);
    }

    public function seedTicketLinks(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_ticket_links', 'id', [['id' => 1, 'conversation_id' => 1, 'ticket_type' => 'demo', 'ticket_id' => '1', 'created_by' => $c['userId']]], $c['now']);
    }

    public function seedGroupPermissions(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_group_permissions', 'id', [['id' => 1, 'conversation_id' => 1, 'can_post' => 1, 'can_invite' => 1, 'can_pin' => 1]], $c['now']);
    }

    public function seedRetentionPolicies(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_retention_policies', 'id', [['id' => 1, 'scope' => 'default', 'retention_days' => 365, 'is_active' => 1]], $c['now']);
    }

    public function seedDeletionRequests(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_deletion_requests', 'id', [['id' => 1, 'conversation_id' => 1, 'requested_by' => $c['userId'], 'status' => 'pending', 'reason' => 'Demo request']], $c['now']);
    }

    public function seedSyncJobs(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('messenger_sync_jobs', 'id', [['id' => 1, 'job_type' => 'demo', 'status' => 'pending', 'payload' => json_encode(['demo' => true])]], $c['now']);
    }
}

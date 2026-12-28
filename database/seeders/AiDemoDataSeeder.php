<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsDemoData;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AiDemoDataSeeder extends Seeder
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
            'ai_conversations' => 'seedConversations',
            'ai_messages' => 'seedMessages',
            'ai_audit_logs' => 'seedAuditLogs',
            'ai_downloads' => 'seedDownloads',
            'ai_attachments' => 'seedAttachments',
            'ai_documents' => 'seedDocuments',
            'ai_document_versions' => 'seedDocumentVersions',
            'ai_document_chunks' => 'seedDocumentChunks',
            'ai_document_jobs' => 'seedDocumentJobs',
            'ai_usage_events' => 'seedUsageEvents',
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

        return $this->upsertRows('ai_conversations', 'id', [['id' => 1, 'user_id' => $c['userId'], 'title' => 'Demo Conversation', 'last_message_at' => $c['now']]], $c['now']);
    }

    public function seedMessages(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_messages', 'id', [['id' => 1, 'conversation_id' => 1, 'user_id' => $c['userId'], 'role' => 'user', 'message' => 'Hello (demo)', 'metadata' => json_encode(['demo' => true])]], $c['now']);
    }

    public function seedAuditLogs(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_audit_logs', 'id', [['id' => 1, 'user_id' => $c['userId'], 'conversation_id' => 1, 'permission_checked' => 'read,ai_assistant', 'tool_name' => 'demo', 'request_summary' => 'Demo audit row', 'success' => 1]], $c['now']);
    }

    public function seedDownloads(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_downloads', 'id', [['id' => 1, 'token' => 'demo-download-token', 'user_id' => $c['userId'], 'permission_required' => 'read,ai_assistant', 'filename' => 'demo.txt', 'disk' => 'local', 'path' => 'demo/demo.txt', 'content_type' => 'text/plain', 'expires_at' => now()->addDay()]], $c['now']);
    }

    public function seedAttachments(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_attachments', 'id', [['id' => 1, 'user_id' => $c['userId'], 'ai_message_id' => 1, 'ai_conversation_id' => 1, 'token' => 'demo-attachment-token', 'disk' => 'local', 'path' => 'demo/demo.txt', 'original_name' => 'demo.txt', 'mime' => 'text/plain', 'size' => 4, 'expires_at' => now()->addDay()]], $c['now']);
    }

    public function seedDocuments(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_documents', 'id', [['id' => 1, 'title' => 'Demo Document', 'version_count' => 1, 'extension' => 'txt', 'mime_type' => 'text/plain', 'size_bytes' => 4, 'checksum' => 'demo-checksum', 'storage_disk' => 'local', 'storage_path' => 'demo/demo.txt', 'status' => 'ready', 'visibility' => 'private', 'roles' => json_encode([]), 'uploaded_by' => $c['userId'], 'error_message' => null]], $c['now']);
    }

    public function seedDocumentVersions(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_document_versions', 'id', [['id' => 1, 'document_id' => 1, 'version' => 1, 'stored_name' => 'demo-v1.txt', 'size_bytes' => 4, 'checksum' => 'demo-checksum-v1', 'status' => 'ready', 'error_message' => null, 'processing_started_at' => $c['now'], 'processed_at' => $c['now']]], $c['now']);
    }

    public function seedDocumentChunks(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_document_chunks', 'id', [['id' => 1, 'document_version_id' => 1, 'chunk_index' => 0, 'content' => 'Demo chunk content', 'char_count' => 18, 'qdrant_id' => 'demo-qdrant-1']], $c['now']);
    }

    public function seedDocumentJobs(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_document_jobs', 'id', [['id' => 1, 'document_id' => 1, 'document_version_id' => 1, 'status' => 'completed', 'attempts' => 1, 'error_message' => null, 'processed_at' => $c['now']]], $c['now']);
    }

    public function seedUsageEvents(): int
    {
        $c = $this->ctx();

        return $this->upsertRows('ai_usage_events', 'id', [['id' => 1, 'user_id' => $c['userId'], 'provider' => 'demo', 'model' => 'demo', 'request_type' => 'chat', 'prompt_tokens' => 1, 'completion_tokens' => 1, 'total_tokens' => 2, 'cost' => 0, 'currency' => 'USD', 'status' => 'ok', 'metadata' => json_encode(['demo' => true])]], $c['now']);
    }
}

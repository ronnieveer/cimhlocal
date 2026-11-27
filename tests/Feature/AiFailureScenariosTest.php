<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AclSeeder;
use Database\Seeders\AiAssistantSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * STEP 17 (failure scenarios) + STEP 18 (rollback to the legacy provider).
 *
 * The assistant must keep the rest of the application working no matter what
 * the local LLM / vector store does, and every AI request must degrade to a
 * user-friendly reply instead of an error. Rollback means switching
 * AI_PROVIDER back to the offline engine: no frontend change, no external HTTP.
 */
class AiFailureScenariosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            FormButtonSeeder::class,
            RoleSeeder::class,
            CenterSeeder::class,
            AclSeeder::class,
            AiAssistantSeeder::class,
        ]);

        config(['ai.enabled' => true]);
        config(['ai.provider' => 'local']);
    }

    private function user(string $email, string $roleName): User
    {
        $role = Role::query()->where('userRoleName', $roleName)->firstOrFail();

        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('secret123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function loginAs(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'secret123',
        ])->assertOk();
    }

    private function admin(): User
    {
        return $this->user('fail-admin@demo.com', 'Admin');
    }

    // --------------------------------------------------- model unavailable

    public function test_local_model_connection_refused_returns_friendly_reply(): void
    {
        Http::fake([
            '*/v1/chat/completions' => fn () => throw new ConnectionException('cURL error 7: Failed to connect to 127.0.0.1 port 11434 after 0 ms: Could not connect to server'),
        ]);

        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', ['message' => 'what is the meaning of life'])
            ->assertOk()
            ->json('assistant_message.message');

        $this->assertStringContainsString("couldn't reach the local AI model", $reply);
        $this->assertStringNotContainsString('ConnectionException', $reply);
        $this->assertStringNotContainsString('SQLSTATE', $reply);
    }

    public function test_local_model_timeout_returns_friendly_reply(): void
    {
        Http::fake([
            '*/v1/chat/completions' => fn () => throw new ConnectionException('cURL error 28: Operation timed out after 120013 milliseconds with 0 bytes received'),
        ]);

        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', ['message' => 'what is the meaning of life'])
            ->assertOk()
            ->json('assistant_message.message');

        $this->assertStringContainsString("couldn't reach the local AI model", $reply);
    }

    // ------------------------------------------------- rag / qdrant failure

    public function test_chat_keeps_working_when_qdrant_is_down_during_retrieval(): void
    {
        config(['ai.rag.enabled' => true]);

        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2, 0.3]]]),
            '*points/search' => Http::response([], 500),
            '*/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Answered without knowledge.']]],
            ]),
        ]);

        $admin = $this->admin();
        $this->loginAs($admin);

        $reply = $this->postJson('/api/ai/chat', ['message' => 'what are the OPD timings'])
            ->assertOk()
            ->json('assistant_message.message');

        $this->assertSame('Answered without knowledge.', $reply);

        // Retrieval was attempted and degraded to zero chunks - never an error.
        $this->assertDatabaseHas('ai_audit_logs', [
            'user_id' => $admin->id,
            'tool_name' => 'rag:retrieve',
            'success' => true,
            'request_summary' => 'hybrid 0 dense + 0 keyword -> 0 chunk(s)',
        ]);
    }

    public function test_retrieval_is_skipped_when_rag_disabled(): void
    {
        config(['ai.rag.enabled' => false]);

        Http::fake([
            '*/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'ok']]],
            ]),
        ]);

        $this->loginAs($this->admin());

        $this->postJson('/api/ai/chat', ['message' => 'what are the OPD timings'])
            ->assertOk();

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/api/embed'));
    }

    public function test_document_upload_degrades_to_failed_when_qdrant_unavailable(): void
    {
        Storage::fake('local');

        Http::fake([
            '*/api/embed' => Http::response([
                'embeddings' => array_fill(0, 1, [0.1, 0.2, 0.3]),
            ]),
            // Catch-all: every Qdrant call (collection check, create, upsert)
            // behaves as an unavailable vector store so the upload fails cleanly.
            '*' => Http::response([], 500),
        ]);

        $this->loginAs($this->admin());

        $response = $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->createWithContent('opd.txt', 'OPD timings are 9am to 5pm.'),
        ])->assertCreated();

        $document = $response->json('document');

        $this->assertSame('failed', $document['status']);
        $this->assertNotEmpty($document['error_message']);

        // The error must stay readable, never a raw stack / SQL leak.
        $this->assertStringNotContainsString('SQLSTATE', $document['error_message']);
        $this->assertStringNotContainsString('Stack trace', $document['error_message']);
        $this->assertStringNotContainsString('#0', $document['error_message']);

        $this->assertDatabaseHas('ai_documents', ['id' => $document['id'], 'status' => 'failed']);
        $this->assertDatabaseHas('ai_document_jobs', ['document_id' => $document['id'], 'status' => 'failed']);
    }

    // ---------------------------------------------------------- ai disabled

    public function test_disabled_ai_blocks_chat_but_rest_of_app_keeps_working(): void
    {
        config(['ai.enabled' => false]);

        $this->loginAs($this->admin());

        $this->postJson('/api/ai/chat', ['message' => 'hi'])
            ->assertStatus(503)
            ->assertJson(['message' => 'The AI assistant is disabled.']);

        // The rest of the application is unaffected.
        $this->getJson('/api/auth/me')->assertOk();
        $this->getJson('/api/ai/config')->assertOk()->assertJson(['enabled' => false]);
    }

    // ------------------------------------------------------- STEP 18 rollback

    public function test_rollback_to_legacy_provider_answers_offline_with_no_http(): void
    {
        config(['ai.provider' => 'legacy']);
        Http::fake();

        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', ['message' => 'show me the countries'])
            ->assertOk()
            ->json('assistant_message.message');

        $this->assertStringContainsString('Countries', $reply);

        // The offline engine must never touch an external service.
        Http::assertNothingSent();
    }

    public function test_config_reports_provider_and_switches_back_to_local(): void
    {
        $this->loginAs($this->admin());

        config(['ai.provider' => 'legacy']);
        $this->getJson('/api/ai/config')->assertOk()->assertJson(['provider' => 'legacy']);

        config(['ai.provider' => 'local']);
        $this->getJson('/api/ai/config')->assertOk()->assertJson(['provider' => 'local']);
    }
}

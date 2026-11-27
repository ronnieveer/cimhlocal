<?php

namespace Tests\Feature;

use App\Models\AiDocument;
use App\Models\AiDocumentChunk;
use App\Models\AiDocumentVersion;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AclSeeder;
use Database\Seeders\AiAssistantSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The knowledge-document management API (admin only) - the connection between
 * the STEP 9/10/11 indexing pipeline and the application, consumed through the
 * same authenticated API as the existing chat UI.
 */
class AiDocumentApiTest extends TestCase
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

    private ?User $cachedAdmin = null;

    private ?User $cachedDoctor = null;

    private function admin(): User
    {
        return $this->cachedAdmin ??= $this->user('doc-admin@demo.com', 'Admin');
    }

    private function doctor(): User
    {
        return $this->cachedDoctor ??= $this->user('doc-doctor@demo.com', 'Doctor');
    }

    /** The embedding model returns one vector per chunk; Qdrant accepts upserts. */
    private function fakeIndexingEndpoint(): void
    {
        Http::fake([
            '*/api/embed' => fn ($request) => Http::response([
                'embeddings' => array_fill(0, count($request->data()['input'] ?? []), [0.1, 0.2, 0.3]),
            ]),
            '*points/*' => Http::response(['result' => []]),
            '*collections*' => Http::response(['result' => []]),
        ]);
    }

    private function makeDocument(User $uploader, string $title = 'Known Policy'): AiDocument
    {
        Storage::fake('local');

        $document = AiDocument::create([
            'title' => $title,
            'version_count' => 1,
            'extension' => 'txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 1,
            'checksum' => str_repeat('a', 64),
            'storage_disk' => 'local',
            'storage_path' => 'ai-documents/known.txt',
            'status' => 'ready',
            'visibility' => 'public',
            'uploaded_by' => $uploader->id,
        ]);

        $version = AiDocumentVersion::create([
            'document_id' => $document->id,
            'version' => 1,
            'stored_name' => 'known.txt',
            'size_bytes' => 1,
            'checksum' => str_repeat('a', 64),
            'status' => 'ready',
            'processed_at' => now(),
        ]);

        AiDocumentChunk::create([
            'document_version_id' => $version->id,
            'chunk_index' => 0,
            'content' => 'known policy content',
            'char_count' => 20,
            'qdrant_id' => '33333333-3333-3333-3333-333333333333',
            'created_at' => now(),
        ]);

        Storage::disk('local')->put('ai-documents/known.txt', 'known policy content');

        return $document;
    }

    // ------------------------------------------------------------ authorization

    public function test_guest_cannot_access_document_endpoints(): void
    {
        $this->getJson('/api/ai/documents')->assertStatus(401);
        $this->deleteJson('/api/ai/documents/1')->assertStatus(401);
    }

    public function test_doctor_cannot_list_documents(): void
    {
        $this->loginAs($this->doctor());

        $this->getJson('/api/ai/documents')->assertStatus(403);
    }

    public function test_doctor_cannot_upload_documents(): void
    {
        $this->loginAs($this->doctor());

        $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->createWithContent('secret.txt', 'do not index'),
        ])->assertStatus(403);
    }

    public function test_doctor_cannot_reindex_or_delete_existing_documents(): void
    {
        $doc = $this->makeDocument($this->admin());
        $this->loginAs($this->doctor());

        $this->postJson("/api/ai/documents/{$doc->id}/reindex")->assertStatus(403);
        $this->deleteJson("/api/ai/documents/{$doc->id}")->assertStatus(403);
    }

    // --------------------------------------------------------------- list & config

    public function test_admin_can_list_documents_without_storage_paths(): void
    {
        $doc = $this->makeDocument($this->admin());
        $this->loginAs($this->admin());

        $response = $this->getJson('/api/ai/documents')->assertOk();

        $this->assertSame($doc->id, $response->json('documents.0.id'));
        $this->assertSame('Known Policy', $response->json('documents.0.title'));

        $payload = $response->json('documents.0');
        $this->assertArrayNotHasKey('storage_path', $payload);
        $this->assertArrayNotHasKey('checksum', $payload);
    }

    public function test_config_exposes_document_and_rag_flags(): void
    {
        $this->loginAs($this->admin());

        $this->getJson('/api/ai/config')
            ->assertOk()
            ->assertJson([
                'can_manage_documents' => true,
                'rag_enabled' => false,
                'python_enabled' => false,
            ]);
    }

    public function test_config_denies_document_management_for_doctor(): void
    {
        $this->loginAs($this->doctor());

        $this->getJson('/api/ai/config')
            ->assertOk()
            ->assertJson(['can_manage_documents' => false]);
    }

    // ------------------------------------------------------------------ upload

    public function test_admin_can_upload_and_index_a_txt_document(): void
    {
        $this->fakeIndexingEndpoint();
        Storage::fake('local');
        $this->loginAs($this->admin());

        $response = $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->createWithContent('leave-policy.txt', 'Leave balance resets every April.'),
        ])->assertCreated();

        $document = $response->json('document');

        $this->assertSame('ready', $document['status']);
        $this->assertSame('leave-policy.txt', $document['title']);
        $this->assertArrayNotHasKey('storage_path', $document);

        $this->assertDatabaseHas('ai_documents', ['id' => $document['id'], 'status' => 'ready']);

        $versionId = AiDocumentVersion::query()->where('document_id', $document['id'])->value('id');
        $this->assertNotNull($versionId);
        $this->assertDatabaseHas('ai_document_versions', ['id' => $versionId, 'status' => 'ready']);
        $this->assertDatabaseHas('ai_document_chunks', ['document_version_id' => $versionId]);
    }

    public function test_upload_rejects_invalid_file_type(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->createWithContent('script.exe', 'MZ...'),
        ])->assertStatus(422);
    }

    public function test_upload_rejects_oversized_file(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->create(21 * 1024),
        ])->assertStatus(422);
    }

    public function test_upload_accepts_visibility_and_roles_metadata(): void
    {
        $this->fakeIndexingEndpoint();
        Storage::fake('local');
        $this->loginAs($this->admin());

        $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->createWithContent('restricted.txt', 'restricted content'),
            'visibility' => 'user',
            'roles' => ['Doctor'],
        ])->assertCreated();
    }

    public function test_upload_rejects_invalid_visibility(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->createWithContent('x.txt', 'hello'),
            'visibility' => 'everyone',
        ])->assertStatus(422);
    }

    // ------------------------------------------------------- reindex + destroy

    public function test_admin_can_reindex_a_document(): void
    {
        $this->fakeIndexingEndpoint();
        $doc = $this->makeDocument($this->admin());
        $this->loginAs($this->admin());

        $response = $this->postJson("/api/ai/documents/{$doc->id}/reindex")->assertOk();

        $this->assertSame('ready', $response->json('document.status'));
        $this->assertSame(2, (int) $response->json('document.version_count'));
    }

    public function test_admin_can_delete_a_document(): void
    {
        Http::fake(['*' => Http::response(['result' => true])]);
        $doc = $this->makeDocument($this->admin());
        $this->loginAs($this->admin());

        $this->deleteJson("/api/ai/documents/{$doc->id}")->assertOk();

        $this->assertDatabaseMissing('ai_documents', ['id' => $doc->id]);
        $this->assertDatabaseMissing('ai_document_versions', ['document_id' => $doc->id]);
        $this->assertDatabaseMissing('ai_document_chunks', ['document_version_id' => $doc->id]);
    }

    // --------------------------------------------------------- disabled flag

    public function test_document_endpoints_are_disabled_when_ai_off(): void
    {
        config(['ai.enabled' => false]);
        $this->loginAs($this->admin());

        $this->getJson('/api/ai/documents')->assertStatus(503);
        $this->postJson('/api/ai/documents', [
            'document' => UploadedFile::fake()->createWithContent('x.txt', 'hello'),
        ])->assertStatus(503);
    }
}

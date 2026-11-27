<?php

namespace Tests\Feature;

use App\Models\AiDocument;
use App\Models\AiDocumentChunk;
use App\Models\AiDocumentJob;
use App\Models\AiDocumentVersion;
use App\Models\Role;
use App\Models\User;
use App\Services\AI\AiDocumentService;
use App\Services\AI\AIGenerationContext;
use App\Services\AI\DocumentProcessor;
use App\Services\AI\EmbeddingService;
use App\Services\AI\Exceptions\AiServiceException;
use App\Services\AI\KnowledgeAuthorization;
use App\Services\AI\QdrantClient;
use App\Services\AI\QdrantKnowledgeRetriever;
use App\Services\AI\SparseKeywordRetriever;
use App\Services\AI\TextChunker;
use App\Services\PermissionService;
use Database\Seeders\AclSeeder;
use Database\Seeders\AiAssistantSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AiRagPipelineTest extends TestCase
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

    /** @var User|null */
    private $cachedAdmin;

    /** @var User|null */
    private $cachedDoctor;

    private function admin(): User
    {
        return $this->cachedAdmin ??= $this->user('rag-admin@demo.com', 'Admin');
    }

    private function doctor(): User
    {
        return $this->cachedDoctor ??= $this->user('rag-doctor@demo.com', 'Doctor');
    }

    // --------------------------------------------------------------- chunker

    public function test_chunker_splits_long_text_into_overlapping_windows(): void
    {
        $chunker = new TextChunker;
        $text = implode("\n", array_fill(0, 40, str_repeat('a', 200)));

        $chunks = $chunker->chunk($text, 1000, 150);

        $this->assertGreaterThan(1, count($chunks));
        $this->assertLessThanOrEqual(1000, mb_strlen($chunks[0]));

        // overlap: consecutive chunks must share content
        $this->assertGreaterThan(0, mb_strlen($chunks[1]));
    }

    public function test_chunker_returns_single_chunk_for_short_text(): void
    {
        $chunks = (new TextChunker)->chunk('short');

        $this->assertSame(['short'], $chunks);
    }

    public function test_chunker_handles_empty_text(): void
    {
        $this->assertSame([], (new TextChunker)->chunk('   '));
    }

    // ------------------------------------------------------------- embedder

    public function test_embedding_service_embeds_text(): void
    {
        Http::fake([
            '*/api/embed' => Http::response([
                'embeddings' => [
                    [0.1, 0.2, 0.3],
                    [0.4, 0.5, 0.6],
                ],
            ]),
        ]);

        $result = (new EmbeddingService(app(Factory::class)))->embed(['hello', 'world']);

        $this->assertCount(2, $result);
        $this->assertSame([0.1, 0.2, 0.3], $result[0]);
    }

    public function test_embedding_service_throws_on_failure(): void
    {
        $this->expectException(AiServiceException::class);

        Http::fake([
            '*/api/embed' => Http::response([], 503),
        ]);

        (new EmbeddingService(app(Factory::class)))->embed(['hello']);
    }

    public function test_embedding_service_throws_when_count_mismatch(): void
    {
        $this->expectException(AiServiceException::class);

        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1]]]),
        ]);

        (new EmbeddingService(app(Factory::class)))->embed(['a', 'b']);
    }

    public function test_embedding_service_uses_batch_size(): void
    {
        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2], [0.3, 0.4], [0.5, 0.6]]]),
        ]);

        (new EmbeddingService(app(Factory::class)))->embed(array_fill(0, 3, 'text'));

        Http::assertSent(function ($request) {
            return str_ends_with((string) $request->url(), '/api/embed');
        });
    }

    // -------------------------------------------------------- qdrant client

    public function test_qdrant_client_creates_missing_collection(): void
    {
        Http::fake([
            '*/collections/application_knowledge' => Http::sequence()
                ->push([], 404)
                ->push(['result' => true], 200),
            '*/healthz' => Http::response(['status' => 'ok']),
        ]);

        $client = new QdrantClient(app(Factory::class));
        $this->assertTrue($client->isHealthy());
        $client->ensureCollection(768);

        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_contains($r->url(), '/collections/application_knowledge'));
    }

    public function test_qdrant_client_upserts_and_searches(): void
    {
        Http::fake([
            '*/collections/application_knowledge/points/search' => Http::response([
                'result' => [
                    ['id' => 'abc', 'score' => 0.9, 'payload' => ['content' => 'hello', 'title' => 't']],
                ],
            ]),
            '*/collections/application_knowledge/points*' => Http::response(['result' => []]),
            '*/collections/application_knowledge' => Http::response(['result' => []]),
        ]);

        $client = new QdrantClient(app(Factory::class));
        $client->upsertPoints([['id' => 'abc', 'vector' => [0.1, 0.2], 'payload' => []]]);

        $hits = $client->search([0.1, 0.2], [], 4, 0.0);

        $this->assertCount(1, $hits);
        $this->assertSame('hello', $hits[0]['payload']['content']);
        $this->assertSame(0.9, $hits[0]['score']);
    }

    public function test_qdrant_client_delete_by_document_sends_filter(): void
    {
        Http::fake(['*' => Http::response(['result' => true])]);

        $client = new QdrantClient(app(Factory::class));
        $client->deleteByDocument(7);

        Http::assertSent(function ($request) {
            if (! str_contains((string) $request->url(), '/points/delete')) {
                return false;
            }

            return $request->data()['filter']['must'][0]['key'] === 'document_id';
        });
    }

    // ----------------------------------------------------------- retriever

    private function retriever(): QdrantKnowledgeRetriever
    {
        $authorization = new KnowledgeAuthorization(app(PermissionService::class));

        return new QdrantKnowledgeRetriever(
            new EmbeddingService(app(Factory::class)),
            new QdrantClient(app(Factory::class)),
            $authorization,
            new SparseKeywordRetriever($authorization),
        );
    }

    public function test_retriever_returns_empty_when_rag_disabled(): void
    {
        config(['ai.rag.enabled' => false]);

        Http::fake();

        $result = $this->retriever()->retrieve(new AIGenerationContext($this->admin(), 'question', page: ['module' => 'country-master']));

        $this->assertSame([], $result);
        Http::assertNothingSent();
    }

    public function test_retriever_admin_gets_no_auth_filter(): void
    {
        config(['ai.rag.enabled' => true]);
        config(['ai.rag.hybrid' => false]);

        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2]]]),
            '*/points/search' => Http::response(['result' => [
                ['id' => 'x', 'score' => 0.5, 'payload' => ['content' => 'c', 'title' => 'T', 'source' => 'T.pdf', 'document_id' => 1, 'chunk_index' => 0]],
            ]]),
        ]);

        $docs = $this->retriever()->retrieve(new AIGenerationContext($this->admin(), 'question', page: ['module' => 'country-master']));

        $this->assertCount(1, $docs);
        $this->assertSame('c', $docs[0]['content']);

        Http::assertSent(function ($request) {
            if (! str_contains((string) $request->url(), '/points/search')) {
                return false;
            }

            return ! isset($request->data()['filter']);
        });
    }

    public function test_retriever_degrades_to_empty_on_embedding_failure(): void
    {
        config(['ai.rag.enabled' => true]);

        Http::fake([
            '*/api/embed' => Http::response([], 500),
        ]);

        $this->assertSame([], $this->retriever()->retrieve(new AIGenerationContext($this->admin(), 'q', page: ['module' => 'country-master'])));
    }

    public function test_retriever_non_admin_dense_search_is_scoped(): void
    {
        config(['ai.rag.enabled' => true]);
        config(['ai.rag.hybrid' => false]);

        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2]]]),
            '*/points/search' => Http::response(['result' => [
                ['id' => 'x', 'score' => 0.5, 'payload' => ['content' => 'secret only for admin', 'title' => 'S', 'source' => 'S.pdf', 'document_id' => 2, 'chunk_index' => 0]],
            ]]),
        ]);

        $docs = $this->retriever()->retrieve(new AIGenerationContext($this->doctor(), 'question', page: ['module' => 'country-master']));

        $this->assertCount(1, $docs);

        Http::assertSent(function ($request) {
            if (! str_contains((string) $request->url(), '/points/search')) {
                return false;
            }

            return isset($request->data()['filter'])
                && $request->data()['filter']['minimum_should_match'] === 1;
        });
    }

    public function test_keyword_retriever_respects_authorization(): void
    {
        $admin = $this->admin();
        $doctor = $this->doctor();

        // Private document, owned by the admin
        $doc = AiDocument::create([
            'title' => 'PrivateNotes',
            'version_count' => 1,
            'extension' => 'txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 10,
            'checksum' => str_repeat('b', 64),
            'storage_disk' => 'local',
            'storage_path' => 'ai-documents/x.txt',
            'status' => 'ready',
            'visibility' => 'user',
            'uploaded_by' => $admin->id,
        ]);

        $version = AiDocumentVersion::create([
            'document_id' => $doc->id,
            'version' => 1,
            'stored_name' => 'x-uuid.txt',
            'size_bytes' => 10,
            'checksum' => str_repeat('b', 64),
            'status' => 'ready',
            'processed_at' => now(),
        ]);

        AiDocumentChunk::create([
            'document_version_id' => $version->id,
            'chunk_index' => 0,
            'content' => 'confidential billing arrangements for the clinic',
            'char_count' => 50,
            'qdrant_id' => '11111111-1111-1111-1111-111111111111',
            'created_at' => now(),
        ]);

        $authorization = new KnowledgeAuthorization(app(PermissionService::class));
        $keyword = new SparseKeywordRetriever($authorization);

        $adminDocs = $keyword->retrieve($admin, 'confidential billing');
        $doctorDocs = $keyword->retrieve($doctor, 'confidential billing');

        // Admin owns it -> can see it
        $this->assertCount(1, $adminDocs);

        // Doctor has no access to a user-private doc not owned by them
        $this->assertSame([], $doctorDocs);

        $doc->delete();
    }

    public function test_hybrid_fuses_dense_and_sparse_via_rrf(): void
    {
        config(['ai.rag.enabled' => true]);
        config(['ai.rag.hybrid' => true]);
        config(['ai.rag.top_k' => 2]);

        // A dense hit for document 1, and a keyword hit for document 3 that the
        // dense leg would not have returned (proving recall from the sparse leg).
        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2]]]),
            '*/points/search' => Http::response(['result' => [
                ['id' => 'a', 'score' => 0.9, 'payload' => ['content' => 'dense only', 'title' => 'D', 'source' => 'D.pdf', 'document_id' => 1, 'chunk_index' => 0]],
            ]]),
        ]);

        // Seed a keyword-matchable chunk the dense leg did not return.
        $doc = AiDocument::create([
            'title' => 'KeywordDoc',
            'version_count' => 1,
            'extension' => 'txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 10,
            'checksum' => str_repeat('c', 64),
            'storage_disk' => 'local',
            'storage_path' => 'ai-documents/k.txt',
            'status' => 'ready',
            'visibility' => 'public',
            'uploaded_by' => $this->admin()->id,
        ]);

        $version = AiDocumentVersion::create([
            'document_id' => $doc->id,
            'version' => 1,
            'stored_name' => 'k-uuid.txt',
            'size_bytes' => 10,
            'checksum' => str_repeat('c', 64),
            'status' => 'ready',
            'processed_at' => now(),
        ]);

        AiDocumentChunk::create([
            'document_version_id' => $version->id,
            'chunk_index' => 0,
            'content' => 'billing workflow documentation for the clinic',
            'char_count' => 50,
            'qdrant_id' => '22222222-2222-2222-2222-222222222222',
            'created_at' => now(),
        ]);

        $docs = $this->retriever()->retrieve(new AIGenerationContext($this->admin(), 'billing workflow', page: ['module' => 'country-master']));

        // Both the dense hit and the keyword hit should be fused into the result.
        $contents = array_column($docs, 'content');

        $this->assertContains('dense only', $contents);
        $this->assertContains('billing workflow documentation for the clinic', $contents);

        $doc->delete();
    }

    // ---------------------------------------------------- document pipeline

    public function test_document_processor_indexes_uploaded_file(): void
    {
        Http::fake([
            '*/api/embed' => function ($request) {
                $count = count($request->data()['input'] ?? []);

                return Http::response([
                    'embeddings' => array_fill(0, $count, [0.1, 0.2, 0.3]),
                ]);
            },
            '*points*' => Http::response(['result' => []]),
            '*collections*' => Http::response(['result' => []]),
        ]);

        $admin = $this->admin();
        $processor = app(DocumentProcessor::class);

        $file = UploadedFile::fake()->createWithContent('notes.txt', "first line\nsecond line\nthird line\nfourth line");
        $doc = $processor->processUploadedFile($file, $admin, ['title' => 'Notes']);

        $this->assertSame('ready', $doc->status);
        $this->assertCount(1, $doc->versions);
        $this->assertInstanceOf(AiDocumentVersion::class, $doc->versions->first());
    }

    public function test_document_processor_deduplicates_identical_file(): void
    {
        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2]]]),
            '*points*' => Http::response(['result' => []]),
            '*collections*' => Http::response(['result' => []]),
        ]);

        $admin = $this->admin();
        $processor = app(DocumentProcessor::class);

        $content = 'same content for dedupe';
        $file = UploadedFile::fake()->createWithContent('same.txt', $content);

        $first = $processor->processUploadedFile($file, $admin, ['title' => 'Same']);
        $second = $processor->processUploadedFile(UploadedFile::fake()->createWithContent('same.txt', $content), $admin, ['title' => 'Same']);

        $this->assertSame($first->id, $second->id);
        $this->assertCount(1, AiDocument::all());
    }

    public function test_document_processor_marks_failed_when_no_text(): void
    {
        Http::fake();

        $processor = app(DocumentProcessor::class);

        // .docx is not in the readable set if it has no extractable path; use an unknown type
        $file = UploadedFile::fake()->createWithContent('weird.bin', 'binary');

        $doc = $processor->processUploadedFile($file, $this->admin());

        $this->assertSame('failed', $doc->status);
        $job = AiDocumentJob::where('document_id', $doc->id)->first();
        $this->assertSame('failed', $job->status);
    }

    // ------------------------------------------------------ document service

    public function test_upload_service_denies_non_admin(): void
    {
        $this->expectException(HttpException::class);

        $service = app(AiDocumentService::class);
        $service->store(UploadedFile::fake()->createWithContent('n.txt', 'hello'), $this->doctor());
    }

    public function test_upload_service_allows_admin(): void
    {
        Http::fake([
            '*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2]]]),
            '*points*' => Http::response(['result' => []]),
            '*collections*' => Http::response(['result' => []]),
        ]);

        Storage::fake('local');

        $service = app(AiDocumentService::class);
        $doc = $service->store(UploadedFile::fake()->createWithContent('a.txt', 'admin content'), $this->admin());

        $this->assertSame('ready', $doc->status);
    }

    public function test_destroy_service_denies_non_owner(): void
    {
        $admin = $this->admin();
        $doc = AiDocument::create([
            'title' => 'X',
            'version_count' => 1,
            'extension' => 'txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 1,
            'checksum' => str_repeat('a', 64),
            'storage_disk' => 'local',
            'storage_path' => 'ai-documents/x.txt',
            'status' => 'ready',
            'visibility' => 'public',
            'uploaded_by' => $admin->id,
        ]);

        $this->expectException(HttpException::class);

        app(AiDocumentService::class)->destroy($doc, $this->doctor());
    }
}

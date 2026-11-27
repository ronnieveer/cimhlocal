<?php

namespace App\Services\AI;

use App\Models\AiDocument;
use App\Models\AiDocumentChunk;
use App\Models\AiDocumentJob;
use App\Models\AiDocumentVersion;
use App\Models\User;
use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Indexes a document into the private knowledge base:
 *
 *   1. Store the raw file privately.
 *   2. Checksum-deduplicate: skip if identical file already indexed.
 *   3. Extract readable text (DocumentWorkerInterface - PHP default, optional
 *      Python specialist for scanned PDFs).
 *   4. Chunk (TextChunker).
 *   5. Embed (EmbeddingService).
 *   6. Upsert vectors into Qdrant with authorization-aware payload.
 *   7. Record everything in DB for version management and deletion.
 *
 * All failures are caught and surfaced via the document's status column
 * and AiDocumentJob records — never a crash.
 */
class DocumentProcessor
{
    public function __construct(
        private readonly DocumentWorkerInterface $reader,
        private readonly TextChunker $chunker,
        private readonly EmbeddingService $embeddings,
        private readonly QdrantClient $qdrant,
    ) {}

    /**
     * Process an uploaded file.
     *
     * @param  array{visibility?: string, roles?: array<int, string>}  $meta
     */
    public function processUploadedFile(UploadedFile $file, User $uploader, array $meta = []): AiDocument
    {
        $name = $file->getClientOriginalName();
        $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
        $mime = $file->getMimeType() ?? 'application/octet-stream';
        $disk = Storage::disk('local');
        $storedName = Str::uuid().'.'.$ext;
        $path = 'ai-documents/'.$storedName;

        $disk->put($path, file_get_contents($file->getRealPath()));

        return $this->processFromDisk(
            disk: $disk,
            path: $path,
            storedName: $storedName,
            originalName: $name,
            extension: $ext,
            mimeType: $mime,
            sizeBytes: $file->getSize() ?? 0,
            uploader: $uploader,
            meta: $meta,
        );
    }

    /**
     * Process a file already in the private document storage.
     *
     * When $into is provided the file is (re)indexed as a new version of that
     * document: the checksum dedupe is intentionally skipped because the stored
     * file is identical to itself by definition.
     */
    public function processFromDisk(
        $disk,
        string $path,
        string $storedName,
        string $originalName,
        string $extension,
        string $mimeType,
        int $sizeBytes,
        User $uploader,
        array $meta = [],
        ?AiDocument $into = null,
    ): AiDocument {
        $contentHash = hash_file('sha256', $disk->path($path));
        $title = $meta['title'] ?? pathinfo($originalName, PATHINFO_FILENAME);
        $visibility = $meta['visibility'] ?? 'public';
        $roles = $meta['roles'] ?? null;

        if ($into === null) {
            $existing = AiDocument::where('uploaded_by', $uploader->id)
                ->where('title', $title)
                ->where('checksum', $contentHash)
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $document = $into ?? AiDocument::create([
            'title' => $title,
            'version_count' => 1,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size_bytes' => $sizeBytes,
            'checksum' => $contentHash,
            'storage_disk' => 'local',
            'storage_path' => $path,
            'status' => 'processing',
            'visibility' => $visibility,
            'roles' => $roles,
            'uploaded_by' => $uploader->id,
        ]);

        if ($into !== null) {
            $document->update(['status' => 'processing', 'storage_path' => $path]);
        }

        $job = AiDocumentJob::create([
            'document_id' => $document->id,
            'status' => 'processing',
            'attempts' => 1,
        ]);

        try {
            $newVersionNumber = $into === null ? 1 : $into->version_count + 1;

            $version = AiDocumentVersion::create([
                'document_id' => $document->id,
                'version' => $newVersionNumber,
                'stored_name' => $storedName,
                'size_bytes' => $sizeBytes,
                'checksum' => $contentHash,
                'status' => 'processing',
                'processing_started_at' => now(),
            ]);

            $extracted = $this->reader->extract($disk, $path, $originalName);
            $text = $extracted['content'];

            if ($text === null || trim($text) === '') {
                throw new AiServiceException($extracted['note'] ?? 'No extractable content.');
            }

            $window = (int) config('ai.documents.chunk_window', 1000);
            $overlap = (int) config('ai.documents.chunk_overlap', 150);
            $chunks = $this->chunker->chunk($text, $window, $overlap);

            if ($chunks === []) {
                throw new AiServiceException('No chunks produced.');
            }

            $embeddings = $this->embeddings->embed($chunks);
            $points = [];
            $qdrantPayload = $this->buildPayload($document, $uploader, $visibility, $roles, $version->id);

            foreach ($chunks as $i => $chunk) {
                $qdrantId = QdrantClient::uuid();
                $points[] = [
                    'id' => $qdrantId,
                    'vector' => $embeddings[$i] ?? [],
                    'payload' => array_merge($qdrantPayload, [
                        'chunk_index' => $i,
                        'content' => $chunk,
                    ]),
                ];

                AiDocumentChunk::create([
                    'document_version_id' => $version->id,
                    'chunk_index' => $i,
                    'content' => $chunk,
                    'char_count' => mb_strlen($chunk),
                    'qdrant_id' => $qdrantId,
                    'created_at' => now(),
                ]);
            }

            $this->qdrant->ensureCollection((int) config('ai.embedding.dimension', 768));
            $this->qdrant->upsertPoints($points);

            $version->update(['status' => 'ready', 'processed_at' => now()]);
            $document->update(['status' => 'ready', 'version_count' => $newVersionNumber]);
            $job->update(['status' => 'succeeded', 'processed_at' => now()]);

            return $document->refresh();
        } catch (Throwable $e) {
            Log::error('Document processing failed.', ['document_id' => $document->id, 'error' => $e->getMessage()]);

            // Only controlled, human-readable messages ever reach the UI. Any
            // unexpected exception becomes a generic line - the full detail is
            // logged server-side, never exposed to end users.
            $message = $e instanceof AiServiceException ? $e->getMessage() : 'Document processing failed.';

            $document->update(['status' => 'failed', 'error_message' => $message]);
            $job->update(['status' => 'failed', 'error_message' => $message]);

            return $document->refresh();
        }
    }

    public function deleteDocument(AiDocument $document): void
    {
        $this->qdrant->deleteByDocument($document->id);

        if ($document->storage_path !== '' && Storage::disk($document->storage_disk)->exists($document->storage_path)) {
            Storage::disk($document->storage_disk)->delete($document->storage_path);
        }

        $document->delete();
    }

    public function reindexDocument(AiDocument $document): void
    {
        $this->qdrant->deleteByDocument($document->id);

        $uploader = $document->uploader;

        if ($uploader === null) {
            return;
        }

        $disk = Storage::disk($document->storage_disk);
        $storedName = Str::uuid().'.'.$document->extension;
        $newPath = 'ai-documents/'.$storedName;

        $disk->copy($document->storage_path, $newPath);

        $this->processFromDisk(
            disk: $disk,
            path: $newPath,
            storedName: $storedName,
            originalName: $document->title.'.'.$document->extension,
            extension: $document->extension,
            mimeType: $document->mime_type,
            sizeBytes: $document->size_bytes,
            uploader: $uploader,
            meta: [
                'title' => $document->title,
                'visibility' => $document->visibility,
                'roles' => $document->roles,
            ],
            into: $document,
        );
    }

    private function buildPayload(AiDocument $document, User $uploader, string $visibility, ?array $roles, int $versionId): array
    {
        return [
            'document_id' => $document->id,
            'document_version_id' => $versionId,
            'title' => $document->title,
            'source' => $document->title.'.'.$document->extension,
            'uploaded_by' => $uploader->id,
            'visibility' => $visibility,
            'roles' => $roles ?? [],
        ];
    }
}

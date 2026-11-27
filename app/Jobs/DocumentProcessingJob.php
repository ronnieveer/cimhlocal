<?php

namespace App\Jobs;

use App\Models\AiDocumentJob;
use App\Models\AiDocumentVersion;
use App\Services\AI\DocumentProcessor;
use App\Services\AI\DocumentWorkerInterface;
use App\Services\AI\EmbeddingService;
use App\Services\AI\QdrantClient;
use App\Services\AI\TextChunker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Asynchronous document indexing queue job. Mirrors the synchronous path in
 * DocumentProcessor so a worker can backfill/retry documents that failed.
 *
 * This job is optional: the primary upload path indexes synchronously so no
 * queue worker is required for normal operation. When a worker is available
 * this job provides retryable indexing for queued/failed AiDocumentJobs.
 */
class DocumentProcessingJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $timeout = 600;

    public function __construct(
        public readonly int $documentVersionId,
    ) {}

    public function handle(
        DocumentProcessor $processor,
        DocumentWorkerInterface $reader,
        TextChunker $chunker,
        EmbeddingService $embeddings,
        QdrantClient $qdrant,
    ): void {
        $version = AiDocumentVersion::find($this->documentVersionId);

        if ($version === null) {
            return;
        }

        $job = AiDocumentJob::where('document_version_id', $version->id)->first();

        if ($job === null) {
            $job = AiDocumentJob::create([
                'document_id' => $version->document_id,
                'document_version_id' => $version->id,
                'status' => 'queued',
                'attempts' => 0,
            ]);
        }

        $job->update(['status' => 'processing', 'attempts' => $job->attempts + 1]);

        $uploader = $version->document->uploader;

        if ($uploader === null) {
            $job->update(['status' => 'failed', 'error_message' => 'Uploader no longer exists.']);

            return;
        }

        try {
            $rebuilt = $processor->processFromDisk(
                disk: Storage::disk($version->document->storage_disk),
                path: $version->document->storage_path,
                storedName: $version->stored_name,
                originalName: $version->document->title.'.'.$version->document->extension,
                extension: $version->document->extension,
                mimeType: $version->document->mime_type,
                sizeBytes: $version->size_bytes,
                uploader: $uploader,
                meta: [
                    'title' => $version->document->title,
                    'visibility' => $version->document->visibility,
                    'roles' => $version->document->roles,
                ],
            );

            if ($rebuilt->status === 'ready') {
                $job->update(['status' => 'succeeded', 'processed_at' => now()]);
            } else {
                $job->update(['status' => 'failed', 'error_message' => $rebuilt->error_message, 'processed_at' => now()]);
            }
        } catch (Throwable $e) {
            $job->update(['status' => 'failed', 'error_message' => $e->getMessage(), 'processed_at' => now()]);

            throw $e;
        }
    }
}

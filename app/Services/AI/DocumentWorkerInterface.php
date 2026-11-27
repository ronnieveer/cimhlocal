<?php

namespace App\Services\AI;

use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Abstract, replaceable document-processing capability.
 *
 * Laravel (DocumentProcessor, providers) depends only on this contract, never
 * on a Python or PHP implementation detail. The default implementation wraps
 * the existing AiFileReader; an optional PythonDocumentWorker may be swapped
 * in per-file or used as a specialist that fills gaps (e.g. OCR for scanned
 * PDFs) while falling back to PHP whenever it cannot produce a result.
 */
interface DocumentWorkerInterface
{
    /**
     * Extract readable text from a stored file.
     *
     * @return array{content: string|null, note: string|null}
     */
    public function extract(Filesystem $disk, string $path, string $originalName): array;
}

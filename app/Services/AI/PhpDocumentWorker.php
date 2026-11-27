<?php

namespace App\Services\AI;

use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Default document worker: delegates to the existing AiFileReader (pure PHP,
 * no external binaries). This is the offline-safe, always-available worker.
 */
class PhpDocumentWorker implements DocumentWorkerInterface
{
    public function __construct(private readonly AiFileReader $reader) {}

    public function extract(Filesystem $disk, string $path, string $originalName): array
    {
        return $this->reader->extractFileContent($disk, $path, $originalName);
    }
}

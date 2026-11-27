<?php

namespace App\Services\AI;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

/**
 * Optional specialist document worker (DEFAULT OFF).
 *
 * Runs an isolated Python worker script only for the features PHP cannot do
 * (currently: OCR / scanned PDFs). The script is invoked with one fixed file
 * argument - never with free-form shell input - and must print a single JSON
 * object on stdout: {"content": "...", "note": "..."}.
 *
 * Any failure (script missing, timeout, bad JSON, empty output) falls back to
 * the PHP worker, so enabling Python can never break normal processing.
 *
 * Laravel depends only on DocumentWorkerInterface; this class is replaceable.
 */
class PythonDocumentWorker implements DocumentWorkerInterface
{
    public function __construct(
        private readonly DocumentWorkerInterface $fallback,
        private readonly string $pythonBin,
        private readonly string $script,
        private readonly int $timeoutSeconds,
        private readonly array $features,
    ) {}

    public function extract(Filesystem $disk, string $path, string $originalName): array
    {
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));

        if (! in_array($extension, $this->features, true)) {
            return $this->fallback->extract($disk, $path, $originalName);
        }

        try {
            $process = new Process([
                $this->pythonBin,
                $this->script,
                '--input='.$disk->path($path),
                '--name='.$originalName,
            ], timeout: (float) $this->timeoutSeconds);

            $process->run();

            if (! $process->isSuccessful()) {
                Log::warning('Python document worker failed.', ['exit' => $process->getExitCode()]);

                return $this->fallback->extract($disk, $path, $originalName);
            }

            $payload = json_decode(trim((string) $process->getOutput()), true);

            if (! is_array($payload) || ! array_key_exists('content', $payload) || ! array_key_exists('note', $payload)) {
                Log::warning('Python document worker returned invalid output.');

                return $this->fallback->extract($disk, $path, $originalName);
            }

            $content = $payload['content'];

            if (! is_string($content) || trim($content) === '') {
                return $this->fallback->extract($disk, $path, $originalName);
            }

            $max = (int) config('ai.attachments.read_max_chars', 20000);

            return ['content' => mb_substr($content, 0, $max), 'note' => is_string($payload['note']) ? $payload['note'] : null];
        } catch (\Throwable $e) {
            Log::warning('Python document worker crashed.', ['error' => $e->getMessage()]);

            return $this->fallback->extract($disk, $path, $originalName);
        }
    }
}

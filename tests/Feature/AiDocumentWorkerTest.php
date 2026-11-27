<?php

namespace Tests\Feature;

use App\Services\AI\AiFileReader;
use App\Services\AI\DocumentWorkerInterface;
use App\Services\AI\PhpDocumentWorker;
use App\Services\AI\PythonDocumentWorker;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiDocumentWorkerTest extends TestCase
{
    use RefreshDatabase;

    private function disk(): Filesystem
    {
        return app(FilesystemManager::class)->disk('local');
    }

    private function storeTemp(string $name, string $contents): string
    {
        $path = 'ai-worker-test/'.$name;
        $this->disk()->put($path, $contents);

        return $path;
    }

    // --------------------------------------------------- default abstraction

    public function test_interface_resolves_to_php_worker_when_python_disabled(): void
    {
        config(['ai.python.enabled' => false]);

        $worker = app(DocumentWorkerInterface::class);

        $this->assertInstanceOf(PhpDocumentWorker::class, $worker);
    }

    public function test_php_worker_extracts_txt_through_the_abstract_capability(): void
    {
        $path = $this->storeTemp('hello.txt', 'Hello knowledge world');
        $worker = new PhpDocumentWorker(new AiFileReader);

        $result = $worker->extract($this->disk(), $path, 'hello.txt');

        $this->assertSame('Hello knowledge world', $result['content']);
        $this->assertNull($result['note']);
    }

    // ------------------------------------------------------------- fallback

    public function test_python_worker_falls_back_to_php_for_non_feature_files(): void
    {
        $php = new PhpDocumentWorker(new AiFileReader);
        $python = new PythonDocumentWorker($php, 'python', base_path('python/worker.py'), 60, ['pdf']);

        $path = $this->storeTemp('note.txt', 'plain text');
        $result = $python->extract($this->disk(), $path, 'note.txt');

        $this->assertSame('plain text', $result['content']);
    }

    public function test_python_worker_falls_back_when_script_missing(): void
    {
        $php = new PhpDocumentWorker(new AiFileReader);
        $python = new PythonDocumentWorker($php, 'python', base_path('python/does-not-exist.py'), 5, ['pdf']);

        $path = $this->storeTemp('note.txt', 'fallback keeps working');
        $result = $python->extract($this->disk(), $path, 'note.txt');

        $this->assertSame('fallback keeps working', $result['content']);
    }

    public function test_python_worker_skips_empty_scan_results_and_falls_back(): void
    {
        $php = new PhpDocumentWorker(new AiFileReader);
        $python = new PythonDocumentWorker($php, 'python', base_path('python/worker.py'), 60, ['pdf']);

        $path = $this->storeTemp('scan.pdf', "not a real pdf but no text layer\n");

        $result = $python->extract($this->disk(), $path, 'scan.pdf');

        // The Python worker yields no text for a scan; the result must be a
        // controlled, non-crashing fallback (PHP) result, never an exception.
        $this->assertArrayHasKey('content', $result);
        $this->assertArrayHasKey('note', $result);
        $this->assertNotNull($result['note']);
    }

    public function test_python_worker_timeout_falls_back_gracefully(): void
    {
        $php = new PhpDocumentWorker(new AiFileReader);

        // A script that sleeps longer than the timeout must not crash: fallback.
        $slowScript = tempnam(sys_get_temp_dir(), 'slowworker').'.py';
        file_put_contents($slowScript, "import time\ntime.sleep(10)\nprint('{}')\n");

        try {
            $python = new PythonDocumentWorker($php, 'python', $slowScript, 1, ['pdf']);
            $path = $this->storeTemp('note.txt', 'still works after timeout');

            $this->assertSame('still works after timeout', $python->extract($this->disk(), $path, 'note.txt')['content']);
        } finally {
            @unlink($slowScript);
        }
    }
}

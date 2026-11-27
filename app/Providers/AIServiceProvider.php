<?php

namespace App\Providers;

use App\Services\AI\AiCacheVersion;
use App\Services\AI\AIProviderInterface;
use App\Services\AI\BigPickleProvider;
use App\Services\AI\CachingKnowledgeRetriever;
use App\Services\AI\DocumentWorkerInterface;
use App\Services\AI\KnowledgeRetrieverInterface;
use App\Services\AI\LocalModelProvider;
use App\Services\AI\NullKnowledgeRetriever;
use App\Services\AI\PhpDocumentWorker;
use App\Services\AI\PythonDocumentWorker;
use App\Services\AI\QdrantKnowledgeRetriever;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The offline engine is the default provider. Swapping config('ai.provider')
        // to a different implementation never touches controllers/AIService:
        //   legacy | bigpickle  -> previous offline implementation (rollback-safe)
        //   local                -> new local LLM + RAG implementation
        // Unknown values fall back to the offline engine so a bad config can
        // never take the assistant down.
        $this->app->bind(AIProviderInterface::class, function ($app) {
            $provider = match ((string) config('ai.provider', 'legacy')) {
                'local' => LocalModelProvider::class,
                default => BigPickleProvider::class,
            };

            return $app->make($provider);
        });

        // Knowledge retrieval seam. QdrantKnowledgeRetriever is used when RAG is enabled;
        // otherwise the NullKnowledgeRetriever keeps the local provider running as before.
        $this->app->bind(KnowledgeRetrieverInterface::class, function ($app) {
            $inner = (bool) config('ai.rag.enabled', false)
                ? $app->make(QdrantKnowledgeRetriever::class)
                : $app->make(NullKnowledgeRetriever::class);

            return new CachingKnowledgeRetriever($inner, $app->make(AiCacheVersion::class));
        });

        // Document worker seam (replaceable). Default is the pure-PHP worker.
        // The optional PythonDocumentWorker is only used when explicitly enabled
        // (AI_PYTHON_ENABLED=true) and only for its configured features; it falls
        // back to the PHP worker on any failure, so Python can never break the
        // normal document pipeline.
        $this->app->bind(DocumentWorkerInterface::class, function ($app) {
            if (! (bool) config('ai.python.enabled', false)) {
                return $app->make(PhpDocumentWorker::class);
            }

            return $app->make(PythonDocumentWorker::class, [
                'fallback' => $app->make(PhpDocumentWorker::class),
                'pythonBin' => (string) config('ai.python.bin', 'python'),
                'script' => (string) config('ai.python.script', base_path('python/worker.py')),
                'timeoutSeconds' => (int) config('ai.python.timeout_seconds', 60),
                'features' => (array) config('ai.python.features', ['pdf']),
            ]);
        });
    }

    public function boot(): void
    {
        // Chat turns are per-user rate limited so the assistant cannot be used
        // to hammer the app.
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute((int) config('ai.rate_limit_per_minute', 20))
            ->by($request->user()?->id ?? $request->ip() ?? 'guest'));
    }
}

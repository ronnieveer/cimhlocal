<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Cache;

/**
 * Caches already-authorized knowledge retrieval results. The user id is part
 * of every key, so cached role/ownership-filtered context cannot leak between
 * users. Document versions invalidate entries automatically.
 */
class CachingKnowledgeRetriever implements KnowledgeRetrieverInterface
{
    public function __construct(
        private readonly KnowledgeRetrieverInterface $inner,
        private readonly AiCacheVersion $version,
    ) {}

    public function retrieve(AIGenerationContext $context): array
    {
        if (! (bool) config('ai.cache.knowledge.enabled', true)) {
            return $this->inner->retrieve($context);
        }

        $store = Cache::store($this->version->store());
        $key = $this->key($context);

        return $store->remember($key, (int) config('ai.cache.knowledge_ttl_seconds', 21600), function () use ($context): array {
            return $this->inner->retrieve($context);
        });
    }

    private function key(AIGenerationContext $context): string
    {
        $normalized = strtolower((string) preg_replace('/\s+/u', ' ', trim($context->question)));

        return 'ai:knowledge:v1:'.hash('sha256', implode('|', [
            (string) $context->user->id,
            $normalized,
            (string) ($context->page['module'] ?? ''),
            $this->version->data(),
            $this->version->knowledge(),
            $this->promptsVersion(),
            app()->getLocale(),
        ]));
    }

    private function promptsVersion(): string
    {
        return (string) config('ai.prompt.version', 'unknown');
    }
}

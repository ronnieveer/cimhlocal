<?php

namespace App\Services\AI;

use App\Models\AiDocument;
use App\Models\AiDocumentVersion;
use Illuminate\Support\Facades\Cache;

/**
 * Supplies version strings used in cache keys so prompt/model/document changes
 * cannot return stale answers. All expensive lookups are cached themselves.
 */
class AiCacheVersion
{
    public function data(): string
    {
        return (string) config('ai.cache.data_version', '1');
    }

    public function prompt(): string
    {
        return (string) config('ai.prompt.version', 'unknown');
    }

    public function knowledge(): string
    {
        $ttl = (int) config('ai.cache.knowledge_ttl_seconds', 21600);

        return (string) Cache::store($this->store())->remember('ai:cache-version:knowledge', $ttl, function (): string {
            $version = AiDocumentVersion::query()->max('processed_at')
                ?: AiDocumentVersion::query()->max('created_at')
                ?: AiDocument::query()->max('updated_at')
                ?: '0';

            return (string) $version;
        });
    }

    public function store(): ?string
    {
        $store = config('ai.cache.store');

        return is_string($store) && $store !== '' ? $store : null;
    }
}

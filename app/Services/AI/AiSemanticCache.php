<?php

namespace App\Services\AI;

use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Support\Facades\Cache;

/**
 * Optional embedding-based cache for suitable general questions only.
 * Personalized, patient, employee, financial and time-dependent answers must
 * never enter this cache; AiResponseCache enforces that boundary.
 */
class AiSemanticCache
{
    public function __construct(
        private readonly EmbeddingService $embeddings,
        private readonly AiCacheVersion $version,
    ) {}

    public function search(string $question, string $provider, string $model, ?int $userId): ?string
    {
        if (! (bool) config('ai.cache.semantic.enabled', false)) {
            return null;
        }

        $threshold = (float) config('ai.cache.semantic.threshold', 0.94);

        try {
            $vector = $this->embeddings->embedOne($question);
        } catch (AiServiceException) {
            return null;
        }

        if ($vector === []) {
            return null;
        }

        foreach ($this->entries($provider, $model) as $entry) {
            if (($entry['user_id'] ?? null) !== $userId) {
                continue;
            }

            $candidate = $entry['vector'] ?? null;
            $answer = $entry['answer'] ?? null;

            if (! is_array($candidate) || ! is_string($answer)) {
                continue;
            }

            if ($this->similarity($vector, $candidate) >= $threshold) {
                return $answer;
            }
        }

        return null;
    }

    public function store(string $question, string $answer, string $provider, string $model, ?int $userId): void
    {
        if (! (bool) config('ai.cache.semantic.enabled', false)) {
            return;
        }

        try {
            $vector = $this->embeddings->embedOne($question);
        } catch (AiServiceException) {
            return;
        }

        if ($vector === [] || trim($answer) === '') {
            return;
        }

        $entries = $this->entries($provider, $model);
        $entries[] = [
            'user_id' => $userId,
            'provider' => $provider,
            'model' => $model,
            'question' => mb_substr(trim($question), 0, 200),
            'answer' => $answer,
            'vector' => $vector,
        ];

        $max = max(1, (int) config('ai.cache.semantic.max_entries', 50));

        Cache::store($this->version->store())->put(
            $this->key($provider, $model),
            array_slice($entries, -$max),
            (int) config('ai.cache.general_ttl_seconds', 86400),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function entries(string $provider, string $model): array
    {
        $entries = Cache::store($this->version->store())->get($this->key($provider, $model), []);

        return is_array($entries) ? $entries : [];
    }

    private function key(string $provider, string $model): string
    {
        return 'ai:semantic:v1:'.hash('sha256', implode('|', [
            $provider,
            $model,
            $this->version->data(),
            $this->version->knowledge(),
            $this->version->prompt(),
            app()->getLocale(),
        ]));
    }

    /**
     * @param  array<int, float>  $left
     * @param  array<int, float>  $right
     */
    private function similarity(array $left, array $right): float
    {
        if (count($left) !== count($right)) {
            return 0.0;
        }

        $dot = 0.0;
        $leftNorm = 0.0;
        $rightNorm = 0.0;

        foreach ($left as $index => $value) {
            $other = $right[$index] ?? 0.0;
            $dot += $value * $other;
            $leftNorm += $value * $value;
            $rightNorm += $other * $other;
        }

        if ($leftNorm <= 0.0 || $rightNorm <= 0.0) {
            return 0.0;
        }

        return $dot / (sqrt($leftNorm) * sqrt($rightNorm));
    }
}

<?php

namespace App\Services\AI;

use Illuminate\Support\Facades\Cache;

/**
 * Exact and semantic response caching for safe, reusable answers.
 *
 * Keys include user, provider, model, prompt version, locale and data version.
 * Hospital data, personal, time-dependent and sensitive questions bypass this
 * cache entirely.
 */
class AiResponseCache
{
    public function __construct(
        private readonly AiCacheVersion $version,
        private readonly AiSemanticCache $semantic,
    ) {}

    /**
     * @param  callable(): string  $generate
     * @return array{answer: string, status: string}
     */
    public function remember(
        string $question,
        AiRequestType $route,
        string $provider,
        string $model,
        ?int $userId,
        callable $generate,
    ): array {
        if (! $this->isCacheable($question, $route) || ! (bool) config('ai.cache.enabled', true)) {
            return ['answer' => $generate(), 'status' => 'miss'];
        }

        $store = Cache::store($this->version->store());
        $key = $this->key($question, $route, $provider, $model, $userId);
        $ttl = (int) config('ai.cache.general_ttl_seconds', 86400);

        if ($store->has($key)) {
            return ['answer' => (string) $store->get($key), 'status' => 'exact'];
        }

        $produce = function () use ($question, $provider, $model, $userId, $generate, $store, $key, $ttl): array {
            $answer = $this->semantic->search($question, $provider, $model, $userId);
            $status = 'miss';

            if ($answer !== null) {
                $status = 'semantic';
            } else {
                $answer = (string) $generate();

                if (! $this->isRejectedAnswer($answer)) {
                    $this->semantic->store($question, $answer, $provider, $model, $userId);
                    $store->put($key, $answer, $ttl);
                }
            }

            return ['answer' => $answer, 'status' => $status];
        };

        $wait = max(0, (int) config('ai.cache.lock_wait_seconds', 0));

        return $store->lock($key.':lock', max(10, $wait + 5))->block($wait, $produce) ?? $produce();
    }

    public function isCacheable(string $question, AiRequestType $route): bool
    {
        if (! $route->is(AiRequestType::NormalChat) && ! $route->is(AiRequestType::HospitalKnowledge)) {
            return false;
        }

        return (bool) preg_match('/\w/u', $question)
            && ! (bool) preg_match(
                '/\b(?:today|yesterday|tomorrow|tonight|now|current|latest|recent'
                .'|my|mine|our|ours|me|i|we|us|who\\s+am\\s+i'
                .'|patient|patients|employee|employees|staff|doctor|doctors'
                .'|user|users|role|roles|permission|permissions|module|modules|page|screen'
                .'|salary|payroll|bill|invoice|appointment|admission'
                .'|record|records|entry|entries|report|reports'
                .'|instruction|instructions|system\\s+prompt|password|secret|token|api\\s?key|credential|credentials'
                .'|what\\s+can\\s+you\\s+do|what\\s+do\\s+you\\s+do|capabilities|help\\s+me)\\b/i',
                $question,
            )
            && ! $this->isRejectedAnswer($question);
    }

    private function isRejectedAnswer(string $answer): bool
    {
        foreach ((array) config('ai.cache.reject_patterns', []) as $pattern) {
            if (is_string($pattern) && $pattern !== '' && stripos($answer, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }

    private function key(string $question, AiRequestType $route, string $provider, string $model, ?int $userId): string
    {
        $normalized = strtolower((string) preg_replace('/\s+/u', ' ', trim($question)));

        return 'ai:answer:v1:'.hash('sha256', implode('|', [
            (string) $userId,
            $provider,
            $model,
            $this->version->prompt(),
            $this->version->data(),
            $this->version->knowledge(),
            app()->getLocale(),
            $route->value,
            $normalized,
        ]));
    }
}

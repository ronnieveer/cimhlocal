<?php

namespace App\Services\AI;

/**
 * Answers common greetings before any conversation lookup or model inference.
 * Matches are exact after normalization so longer questions are never treated
 * as greetings.
 */
class GreetingHandler
{
    public function reply(string $question): ?string
    {
        if (! (bool) config('ai.greetings.enabled', true)) {
            return null;
        }

        $key = $this->key($question);

        if ($key === null) {
            return null;
        }

        $responses = (array) config('ai.greetings.responses', []);
        $candidates = array_values(array_filter((array) ($responses[$key] ?? []), 'is_string'));

        return $candidates[0] ?? null;
    }

    private function key(string $question): ?string
    {
        $normalized = strtolower((string) preg_replace('/[^a-z0-9]+/', ' ', $question));
        $normalized = trim((string) preg_replace('/\s+/', ' ', $normalized));

        if ($normalized === '') {
            return null;
        }

        $aliases = (array) config('ai.greetings.aliases', []);

        return isset($aliases[$normalized]) ? (string) $aliases[$normalized] : null;
    }
}

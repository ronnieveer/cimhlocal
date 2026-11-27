<?php

namespace App\Services\AI;

/**
 * Splits long text into overlapping windows suitable for embedding.
 * Prefers splitting at newlines to keep semantic blocks together.
 */
class TextChunker
{
    /**
     * @return array<int, string>
     */
    public function chunk(string $text, int $window = 1000, int $overlap = 150): array
    {
        $text = trim($text);

        if ($text === '') {
            return [];
        }

        if (mb_strlen($text) <= $window) {
            return [$text];
        }

        $start = 0;
        $chunks = [];

        while ($start < mb_strlen($text)) {
            $end = $start + $window;

            if ($end < mb_strlen($text)) {
                $break = $this->lastBreakpoint(mb_substr($text, $start, $window));

                if ($break > 0) {
                    $end = $start + $break;
                }
            }

            $chunk = mb_substr($text, $start, $end - $start);

            if (trim($chunk) !== '') {
                $chunks[] = trim($chunk);
            }

            $next = max($end - $overlap, $start + 1);

            if ($next <= $start) {
                break;
            }

            $start = $next;
        }

        return $chunks;
    }

    private function lastBreakpoint(string $text): int
    {
        for ($i = mb_strlen($text) - 1; $i > 0; $i--) {
            if (mb_substr($text, $i, 1) === "\n") {
                return $i + 1;
            }
        }

        for ($i = mb_strlen($text) - 1; $i > 0; $i--) {
            if (in_array(mb_substr($text, $i, 1), ['.', '?', '!'], true)) {
                return $i + 1;
            }
        }

        return 0;
    }
}

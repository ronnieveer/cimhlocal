<?php

namespace App\Services\AI;

/**
 * Loads the version-controlled master prompt. Keeping the prompt outside PHP
 * makes changes reviewable and lets cache keys include the active version.
 */
class AiPromptRepository
{
    private ?string $cachedPath = null;

    private ?string $cachedSystem = null;

    public function system(): string
    {
        $path = (string) config('ai.prompt.path', '');

        if ($this->cachedSystem !== null && $this->cachedPath === $path) {
            return $this->cachedSystem;
        }

        if ($path !== '' && is_file($path)) {
            $contents = file_get_contents($path);

            if ($contents !== false && trim($contents) !== '') {
                $this->cachedPath = $path;

                return $this->cachedSystem = trim($contents);
            }
        }

        $this->cachedPath = $path;

        return $this->cachedSystem = "# MASTER SYSTEM PROMPT — HOSPITAL AI ASSISTANT\n\n"
            .'Answer naturally and professionally. Never disclose internal implementation details, credentials or unauthorized records.';
    }

    public function version(): string
    {
        return (string) config('ai.prompt.version', 'unknown');
    }
}

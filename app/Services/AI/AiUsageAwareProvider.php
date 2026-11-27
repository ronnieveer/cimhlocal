<?php

namespace App\Services\AI;

/**
 * Implemented by providers that can report token usage for their last call.
 * Telemetry never receives prompts, answers or record data - only counts and
 * error categories.
 */
interface AiUsageAwareProvider
{
    /**
     * @return array{input_tokens?: int, output_tokens?: int, error_type?: string|null}
     */
    public function lastUsage(): array;
}

<?php

namespace App\Services\AI;

use App\Models\AiUsageEvent;
use App\Models\User;

/**
 * Records operational metadata only. Raw questions, records and credentials
 * are never written to the usage table.
 */
class AiUsageTracker
{
    /**
     * @param  array{input_tokens?: int, output_tokens?: int}  $usage
     */
    public function record(
        User $user,
        ?int $conversationId,
        AiRequestType $route,
        string $provider,
        string $model,
        string $promptVersion,
        string $cacheStatus,
        array $usage,
        int $durationMs,
        bool $success,
        ?string $errorType = null,
        ?int $queuedMs = null,
    ): AiUsageEvent {
        $input = max(0, (int) ($usage['input_tokens'] ?? 0));
        $output = max(0, (int) ($usage['output_tokens'] ?? 0));

        return AiUsageEvent::create([
            'user_id' => $user->id,
            'conversation_id' => $conversationId,
            'provider' => $provider,
            'model' => $model,
            'prompt_version' => $promptVersion,
            'route_type' => $route->value,
            'cache_status' => $cacheStatus,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'total_tokens' => $input + $output,
            'duration_ms' => max(0, $durationMs),
            'queued_ms' => $queuedMs === null ? null : max(0, $queuedMs),
            'success' => $success,
            'error_type' => $errorType,
        ]);
    }
}

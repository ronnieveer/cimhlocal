<?php

namespace App\Services\AI;

/**
 * Any AI provider must return a markdown reply for a chat turn.
 *
 * Implementations are bound by the service provider keyed on config('ai.provider')
 * so switching providers never touches controllers or the AIService.
 */
interface AIProviderInterface
{
    public function name(): string;

    /**
     * Produce the assistant's reply for the given chat turn. The provider may
     * use the injected controlled tools only - it can never touch the database,
     * filesystem or terminal directly.
     */
    public function generate(AIGenerationContext $context): string;
}

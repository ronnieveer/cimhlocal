<?php

namespace App\Services\AI;

use App\Models\AiAttachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read-only snapshot of everything a single chat turn needs. The provider
 * implementation decides how (offline or online) to produce the reply.
 */
class AIGenerationContext
{
    /**
     * @param  User  $user  the authenticated user (never client-supplied)
     * @param  string  $question  the current user message
     * @param  array<int, array{role: string, content: string}>  $history  recent messages (older history truncated)
     * @param  array{route?: string, page?: string, module?: string}|null  $page  safe current-page context from the frontend
     * @param  Collection<int, AiAttachment>|null  $attachments  the user's own files attached to this turn
     * @param  AiRouteDecision|null  $route  centralized first-stage route decision
     */
    public function __construct(
        public readonly User $user,
        public readonly string $question,
        public readonly array $history = [],
        public readonly ?array $page = null,
        public readonly ?Collection $attachments = null,
        public readonly ?AiRouteDecision $route = null,
    ) {}

    public function pageModule(): ?string
    {
        $module = strtolower((string) ($this->page['module'] ?? ''));

        return $module !== '' ? $module : null;
    }

    public function requestType(): AiRequestType
    {
        return $this->route?->type ?? AiRequestType::NormalChat;
    }
}

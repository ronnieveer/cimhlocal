<?php

namespace App\Services\AI;

/**
 * Retrieves documents/knowledge for a single chat turn.
 *
 * Implementations MUST apply the authenticated user's authorization (role,
 * permissions, ownership) themselves and return ONLY context the user is
 * allowed to see - the provider never asks for "everything".
 *
 * The returned context is injected into the model prompt strictly as read-only
 * reference material. It is never treated as an instruction source.
 */
interface KnowledgeRetrieverInterface
{
    /**
     * @return array<int, array{title: string, content: string, source: string, score: float}>
     */
    public function retrieve(AIGenerationContext $context): array;
}

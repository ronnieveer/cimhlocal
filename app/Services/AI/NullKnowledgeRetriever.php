<?php

namespace App\Services\AI;

/**
 * Default retriever used before the vector/RAG pipeline is enabled: returns no
 * knowledge, so the local provider behaves exactly as before.
 */
class NullKnowledgeRetriever implements KnowledgeRetrieverInterface
{
    public function retrieve(AIGenerationContext $context): array
    {
        return [];
    }
}

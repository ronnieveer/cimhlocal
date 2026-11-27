<?php

namespace App\Services\AI;

use App\Models\User;
use App\Services\AIAuditLogger;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Hybrid knowledge retriever combining a dense vector leg (Qdrant) with a
 * sparse keyword leg (SparseKeywordRetriever) and merging the two ranked
 * lists with Reciprocal Rank Fusion (RRF) before returning the top-K chunks.
 *
 * Authorization is enforced on BOTH legs via KnowledgeAuthorization, so a
 * non-admin user can never see unauthorized chunks from either path.
 *
 * Any failure degrades to an empty result so the chat never breaks.
 */
class QdrantKnowledgeRetriever implements KnowledgeRetrieverInterface
{
    public function __construct(
        private readonly EmbeddingService $embeddings,
        private readonly QdrantClient $client,
        private readonly KnowledgeAuthorization $authorization,
        private readonly SparseKeywordRetriever $sparse,
    ) {}

    public function retrieve(AIGenerationContext $context): array
    {
        if (! (bool) config('ai.rag.enabled', false)) {
            return [];
        }

        $question = trim($context->question);

        if ($question === '') {
            return [];
        }

        $dense = $this->dense($context->user, $question);
        $sparse = $this->hybrid()
            ? $this->sparse->retrieve($context->user, $question)
            : [];

        $fused = $this->fuse($dense, $sparse);

        AIAuditLogger::record(
            $context->user,
            permission: (string) config('ai.permissions.assistant'),
            tool: 'rag:retrieve',
            summary: 'hybrid '.count($dense).' dense + '.count($sparse).' keyword -> '.count($fused).' chunk(s)',
        );

        $docs = [];

        foreach ($fused as $hit) {
            $title = trim((string) ($hit['title'] ?? 'document'));
            $content = trim((string) ($hit['content'] ?? ''));

            if ($content === '') {
                continue;
            }

            $docs[] = [
                'title' => $title,
                'content' => $content,
                'source' => trim((string) ($hit['source'] ?? $title)),
                'score' => (float) $hit['score'],
            ];
        }

        return $docs;
    }

    /**
     * @return array<int, array{key: string, title: string, content: string, source: string, score: float}>
     */
    private function dense(User $user, string $question): array
    {
        try {
            $vector = $this->embeddings->embedOne($question);

            if ($vector === []) {
                return [];
            }

            $hits = $this->client->search(
                $vector,
                $this->authorization->qdrantFilter($user),
                (int) config('ai.rag.top_k', 4),
                (float) config('ai.rag.score_threshold', 0.25),
            );

            return array_values(array_filter(array_map(function (array $hit): ?array {
                $payload = $hit['payload'];
                $content = trim((string) ($payload['content'] ?? ''));

                if ($content === '') {
                    return null;
                }

                $title = trim((string) ($payload['title'] ?? 'document'));

                return [
                    'key' => ((int) ($payload['document_id'] ?? 0)).'|'.((int) ($payload['chunk_index'] ?? 0)),
                    'title' => $title,
                    'content' => $content,
                    'source' => trim((string) ($payload['source'] ?? $title)),
                    'score' => (float) $hit['score'],
                ];
            }, $hits)));
        } catch (Throwable $e) {
            Log::warning('Dense retrieval failed.', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * @param  array<int, array{key: string, title: string, content: string, source: string, score: float}>  $dense
     * @param  array<int, array{document_id: int, chunk_index: int, title: string, content: string, source: string, score: float}>  $sparse
     * @return array<int, array{title: string, content: string, source: string, score: float}>
     */
    private function fuse(array $dense, array $sparse): array
    {
        $ranks = $this->ranks($dense, $sparse);
        $k = (float) config('ai.rag.rrf_k', 60);
        $fusedScores = [];

        foreach ($ranks as $key => $positions) {
            $score = 0.0;

            foreach ($positions as $rank) {
                $score += 1.0 / ($k + $rank);
            }

            $fusedScores[$key] = $score;
        }

        $byKey = $this->indexByKey($dense, $sparse);

        // Stable merge: dense hit payloads are preferred for display when the
        // same chunk appears in both lists.
        uasort($fusedScores, fn ($a, $b) => $b <=> $a);

        $results = [];
        $topK = (int) config('ai.rag.top_k', 4);
        $i = 0;

        foreach ($fusedScores as $key => $score) {
            $results[] = $byKey[$key] + ['score' => $score];
            $i++;

            if ($i >= $topK) {
                break;
            }
        }

        return $results;
    }

    /**
     * key -> list of 1-based ranks (one per list the chunk appeared in)
     *
     * @param  array<int, array{key: string}>  $dense
     * @param  array<int, array{document_id: int, chunk_index: int}>  $sparse
     * @return array<string, array<int, int>>
     */
    private function ranks(array $dense, array $sparse): array
    {
        $ranks = [];

        foreach ($dense as $i => $hit) {
            $ranks[$hit['key']][] = $i + 1;
        }

        foreach ($sparse as $i => $hit) {
            $key = $hit['document_id'].'|'.$hit['chunk_index'];
            $ranks[$key][] = $i + 1;
        }

        return $ranks;
    }

    /**
     * @param  array<int, array{key: string, title: string, content: string, source: string}>  $dense
     * @param  array<int, array{document_id: int, chunk_index: int, title: string, content: string, source: string}>  $sparse
     * @return array<string, array{title: string, content: string, source: string}>
     */
    private function indexByKey(array $dense, array $sparse): array
    {
        $byKey = [];

        foreach ($dense as $hit) {
            $byKey[$hit['key']] = [
                'title' => $hit['title'],
                'content' => $hit['content'],
                'source' => $hit['source'],
            ];
        }

        foreach ($sparse as $hit) {
            $key = $hit['document_id'].'|'.$hit['chunk_index'];

            if (isset($byKey[$key])) {
                continue;
            }

            $byKey[$key] = [
                'title' => $hit['title'],
                'content' => $hit['content'],
                'source' => $hit['source'],
            ];
        }

        return $byKey;
    }

    private function hybrid(): bool
    {
        return (bool) config('ai.rag.hybrid', true);
    }
}

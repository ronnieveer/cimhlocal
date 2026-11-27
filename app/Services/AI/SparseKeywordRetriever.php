<?php

namespace App\Services\AI;

use App\Models\AiDocumentChunk;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sparse "keyword" leg of the hybrid retrievAL pipeline.
 *
 * It scores stored chunks with a lightweight BM25-style term model over the
 * query tokens and returns the same document shape as the dense leg so the
 * orchestrator can fuse them with Reciprocal Rank Fusion.
 *
 * The candidate set is bounded (config ai.rag.sparse_candidate_limit) so large
 * knowledge bases never load the whole table into memory, and authorization
 * (KnowledgeAuthorization) is applied to every query.
 */
class SparseKeywordRetriever
{
    private const STOPWORDS = [
        'the', 'and', 'for', 'are', 'was', 'with', 'that', 'this', 'from',
        'what', 'how', 'which', 'where', 'when', 'your', 'you', 'our', 'can',
        'i', 'a', 'an', 'to', 'of', 'on', 'in', 'is', 'it', 'by', 'as', 'at',
    ];

    public function __construct(
        private readonly KnowledgeAuthorization $authorization,
    ) {}

    /**
     * @return array<int, array{title: string, content: string, source: string, score: float, document_id: int, chunk_index: int}>
     */
    public function retrieve(User $user, string $question): array
    {
        $tokens = $this->tokens($question);

        if ($tokens === []) {
            return [];
        }

        try {
            $candidates = $this->candidates($user, $tokens);
        } catch (Throwable $e) {
            Log::warning('Keyword retrieval failed.', ['error' => $e->getMessage()]);

            return [];
        }

        if ($candidates->isEmpty()) {
            return [];
        }

        $avgLen = $this->averageLength($candidates);
        $scores = [];

        foreach ($candidates as $chunk) {
            $scores[] = [
                'score' => $this->scoreChunk($chunk->content, $tokens, $avgLen),
                'chunk' => $chunk,
            ];
        }

        usort($scores, fn ($a, $b) => $b['score'] <=> $a['score']);

        $results = [];
        $limit = (int) config('ai.rag.sparse_result_limit', 10);

        foreach (array_slice($scores, 0, $limit) as $entry) {
            if ($entry['score'] <= 0.0) {
                break;
            }

            $chunk = $entry['chunk'];
            $title = (string) ($chunk->document_title ?? 'document');
            $extension = (string) ($chunk->document_extension ?? '');

            $results[] = [
                'title' => $title,
                'content' => $chunk->content,
                'source' => $extension !== '' ? $title.'.'.$extension : $title,
                'score' => $entry['score'],
                'document_id' => $chunk->document_id,
                'chunk_index' => $chunk->chunk_index,
            ];
        }

        return $results;
    }

    /**
     * @return Collection<int, AiDocumentChunk>
     */
    private function candidates(User $user, array $tokens)
    {
        $candidateLimit = (int) config('ai.rag.sparse_candidate_limit', 200);

        $query = AiDocumentChunk::query()
            ->select([
                'ai_document_chunks.id',
                'ai_document_chunks.content',
                'ai_document_chunks.chunk_index',
                'ai_document_versions.document_id',
                'ai_documents.title as document_title',
                'ai_documents.extension as document_extension',
            ])
            ->join('ai_document_versions', 'ai_document_versions.id', '=', 'ai_document_chunks.document_version_id')
            ->join('ai_documents', 'ai_documents.id', '=', 'ai_document_versions.document_id')
            ->where('ai_documents.status', 'ready');

        $this->authorization->scopeDocuments($user, $query);

        $query->where(function ($q) use ($tokens) {
            foreach (array_slice($tokens, 0, 8) as $token) {
                $like = '%'.$token.'%';
                $q->orWhere('ai_document_chunks.content', 'like', $like);
            }
        });

        return $query->limit($candidateLimit)->get();
    }

    private function averageLength($candidates): float
    {
        if ($candidates->isEmpty()) {
            return 1.0;
        }

        $total = 0;

        foreach ($candidates as $c) {
            $total += mb_strlen($c->content);
        }

        $avg = $total / $candidates->count();

        return max(1.0, $avg);
    }

    /**
     * @param  array<int, string>  $tokens
     */
    private function scoreChunk(string $content, array $tokens, float $avgLen): float
    {
        $terms = $this->tokens($content);
        $termCount = count($terms);

        if ($termCount === 0) {
            return 0.0;
        }

        $frequencies = array_count_values($terms);
        $len = $termCount;
        $k1 = 1.2;
        $b = 0.75;
        $score = 0.0;

        foreach ($tokens as $token) {
            $tf = $frequencies[$token] ?? 0;

            if ($tf === 0) {
                continue;
            }

            $score += ($tf * ($k1 + 1)) / ($tf + $k1 * (1 - $b + $b * ($len / $avgLen)));
        }

        return $score;
    }

    /**
     * @return array<int, string>
     */
    private function tokens(string $text): array
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[^a-z0-9\s]/u', ' ', $text);
        $words = preg_split('/\s+/u', trim($text)) ?: [];

        return array_values(array_filter($words, fn ($w) => mb_strlen($w) > 1 && ! in_array($w, self::STOPWORDS, true)));
    }
}

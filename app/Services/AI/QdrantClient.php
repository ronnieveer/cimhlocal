<?php

namespace App\Services\AI;

use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Minimal Qdrant HTTP client (no external package). Only application knowledge
 * documents live in the vector store - never the live database.
 *
 * Every method throws AiServiceException on failure; callers degrade gracefully.
 */
class QdrantClient
{
    private const DISTANCE = 'Cosine';

    public function __construct(private readonly Factory $http) {}

    public function collection(): string
    {
        return (string) config('ai.qdrant.collection', 'application_knowledge');
    }

    public function isHealthy(): bool
    {
        try {
            return $this->ensureResponse($this->request()->get('/healthz'))->successful();
        } catch (AiServiceException) {
            return false;
        }
    }

    public function collectionExists(): bool
    {
        try {
            $this->ensureResponse($this->request()->get('/collections/'.rawurlencode($this->collection())));

            return true;
        } catch (AiServiceException) {
            return false;
        }
    }

    public function ensureCollection(int $dimension): void
    {
        if ($this->collectionExists()) {
            return;
        }

        $response = $this->ensureResponse($this->request()->put('/collections/'.rawurlencode($this->collection()), [
            'vectors' => ['size' => max(1, $dimension), 'distance' => self::DISTANCE],
            'on_disk_payload' => true,
        ]));
    }

    /**
     * @param  array<int, array{id: string, vector: array<int, float>, payload: array<string, mixed>}>  $points
     */
    public function upsertPoints(array $points): void
    {
        if ($points === []) {
            return;
        }

        $this->ensureResponse($this->request()->put(
            '/collections/'.rawurlencode($this->collection()).'/points?wait=true',
            ['points' => $points],
        ));
    }

    /**
     * @param  array<int, float>  $vector
     * @param  array<string, mixed>|null  $filter
     * @return array<int, array{id: mixed, score: float, payload: array<string, mixed>}>
     */
    public function search(array $vector, ?array $filter, int $limit, float $scoreThreshold = 0.0): array
    {
        if ($vector === []) {
            return [];
        }

        $body = [
            'vector' => $vector,
            'limit' => max(1, $limit),
            'with_payload' => true,
        ];

        if ($filter !== null && $filter !== []) {
            $body['filter'] = $filter;
        }

        if ($scoreThreshold > 0.0) {
            $body['score_threshold'] = $scoreThreshold;
        }

        $response = $this->ensureResponse($this->request()->post(
            '/collections/'.rawurlencode($this->collection()).'/points/search',
            $body,
        ));

        $results = $response->json('result', []);

        if (! is_array($results)) {
            return [];
        }

        return collect($results)->map(function (array $hit): array {
            return [
                'id' => $hit['id'] ?? null,
                'score' => (float) ($hit['score'] ?? 0.0),
                'payload' => is_array($hit['payload'] ?? null) ? $hit['payload'] : [],
            ];
        })->values()->all();
    }

    /**
     * Remove every vector belonging to a document (used before re-indexing).
     * A no-op when the collection does not exist (e.g. a document that failed
     * before its first successful index).
     */
    public function deleteByDocument(int $documentId): void
    {
        if (! $this->collectionExists()) {
            return;
        }

        $this->ensureResponse($this->request()->post(
            '/collections/'.rawurlencode($this->collection()).'/points/delete?wait=true',
            [
                'filter' => [
                    'must' => [['key' => 'document_id', 'match' => ['value' => $documentId]]],
                ],
            ],
        ));
    }

    public static function uuid(): string
    {
        return (string) Str::uuid();
    }

    private function request()
    {
        return $this->http
            ->baseUrl(rtrim((string) config('ai.qdrant.url', 'http://127.0.0.1:6333'), '/'))
            ->timeout((int) config('ai.qdrant.timeout_seconds', 15))
            ->acceptJson()
            ->asJson();
    }

    private function ensureResponse($response)
    {
        if (! $response->successful()) {
            Log::warning('Qdrant request failed.', ['status' => $response->status(), 'body' => substr((string) $response->body(), 0, 300)]);

            throw new AiServiceException('Qdrant returned '.$response->status().'.');
        }

        return $response;
    }
}

<?php

namespace App\Services\AI;

use App\Services\AI\Exceptions\AiServiceException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Log;

/**
 * Embeds text using a local Ollama model (e.g. embeddinggemma, 768-dim).
 * All requests stay on the server; failures raise AiServiceException so the
 * caller decides how to degrade gracefully.
 */
class EmbeddingService
{
    public function __construct(private readonly Factory $http) {}

    /**
     * Embed a list of texts.
     *
     * @param  array<int, string>  $texts
     * @return array<int, array<int, float>>
     *
     * @throws AiServiceException
     */
    public function embed(array $texts): array
    {
        $texts = array_values(array_filter($texts, fn (?string $t) => $t !== null && trim($t) !== ''));

        if ($texts === []) {
            return [];
        }

        $batch = (int) config('ai.embedding.batch_size', 8);
        $embeddings = [];

        foreach (array_chunk($texts, $batch) as $chunk) {
            $payload = [
                'model' => (string) config('ai.embedding.model', 'embeddinggemma'),
                'input' => $chunk,
                'keep_alive' => config('ai.local.keep_alive'),
            ];

            if (config('ai.local.num_gpu') !== null) {
                $payload['options'] = ['num_gpu' => (int) config('ai.local.num_gpu')];
            }

            $response = $this->request()->post(
                rtrim((string) config('ai.local.endpoint', 'http://127.0.0.1:11434'), '/').'/api/embed',
                $payload,
            );

            if (! $response->successful()) {
                Log::warning('Embedding request failed.', ['status' => $response->status()]);

                throw new AiServiceException('Embedding service returned '.$response->status().'.');
            }

            $items = $response->json('embeddings');

            if (! is_array($items)) {
                Log::warning('Embedding response had no embeddings.', ['status' => $response->status()]);

                throw new AiServiceException('Embedding service returned no vectors.');
            }

            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $embeddings[] = array_values(array_map('floatval', $item));
            }
        }

        if (count($embeddings) !== count($texts)) {
            Log::warning('Embedding count mismatch.', ['expected' => count($texts), 'got' => count($embeddings)]);

            throw new AiServiceException('Embedding count did not match the input.');
        }

        return $embeddings;
    }

    /**
     * @return array<int, float>
     *
     * @throws AiServiceException
     */
    public function embedOne(string $text): array
    {
        return $this->embed([$text])[0] ?? [];
    }

    /**
     * The vector dimension of the configured embedding model.
     *
     * @return array<int, float>
     *
     * @throws AiServiceException
     */
    public function sampleVector(): array
    {
        $configured = (int) config('ai.embedding.dimension', 768);

        try {
            $vector = $this->embedOne('dimension probe');
        } catch (AiServiceException) {
            return array_fill(0, $configured, 0.0);
        }

        return $vector === [] ? array_fill(0, $configured, 0.0) : $vector;
    }

    private function request()
    {
        $request = $this->http
            ->timeout((int) config('ai.local.timeout_seconds', 120))
            ->acceptJson();

        if ((string) config('ai.local.api_key', '') !== '') {
            $request = $request->withHeaders(['Authorization' => 'Bearer '.(string) config('ai.local.api_key')]);
        }

        return $request;
    }
}

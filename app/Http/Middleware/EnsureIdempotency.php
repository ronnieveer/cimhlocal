<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Replay protection for mutating API requests.
 *
 * A client that sends an Idempotency-Key header (a UUID minted once per
 * logical form submission) is guaranteed that the controller runs at most
 * once for that key + user + route. Duplicate claims - user double-click,
 * network/browser/reverse-proxy retries, or a response lost after processing -
 * receive the stored response instead of re-executing the side-effect.
 *
 * The atomic claim is the unique (user_id, key, route_hash) insert. A pending
 * claim found by a racing duplicate is polled briefly so the twin's result is
 * replayed; an expired pending claim (the original died mid-flight) is ceded
 * back so a genuine retry can proceed.
 */
class EnsureIdempotency
{
    private const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private const RETENTION_SECONDS = 86400; // 24h

    private const MAX_POLL_MS = 5000;

    private const POLL_INTERVAL_MS = 50;

    public function handle(Request $request, Closure $next): Response
    {
        // Precognitive validation probes never execute a controller, so they
        // must not claim or replay an idempotency key.
        if ($request->isAttemptingPrecognition()) {
            return $next($request);
        }

        $key = $request->header('Idempotency-Key');

        if ($key === null || $key === '' || ! in_array($request->method(), self::MUTATING_METHODS, true)) {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $routeHash = sha1($request->method().'|'.$request->route()?->uri());
        $expiresAt = now()->addSeconds(self::RETENTION_SECONDS);

        try {
            $claimId = DB::table('idempotency_keys')->insertGetId([
                'key' => $key,
                'user_id' => $user->id,
                'route_hash' => $routeHash,
                'status' => 'pending',
                'created_at' => now(),
                'expires_at' => $expiresAt,
            ]);
        } catch (QueryException $e) {
            // The unique (user_id, key, route_hash) constraint fires only when
            // this key is already claimed - by this twin racing itself or by
            // an earlier attempt still in flight / already finished.
            return $this->handleDuplicate($request, $next);
        }

        return $this->runPipelineAndRecord($request, $next, $claimId);
    }

    private function runPipelineAndRecord(Request $request, Closure $next, int $claimId): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            // Best-effort pointer to the affected record when the response
            // announces one (e.g. POST /countries returns {"country":{...}}).
            $entity = $this->extractEntity($response);

            DB::table('idempotency_keys')->where('id', $claimId)->update([
                'status' => 'complete',
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getContent(),
                'entity_type' => $entity['type'],
                'entity_id' => $entity['id'],
            ]);
        } else {
            // Failed attempts must not lock the key - a fixed retry deserves a
            // fresh controller execution instead of a replay of the old error.
            DB::table('idempotency_keys')->where('id', $claimId)->delete();
        }

        return $response;
    }

    private function handleDuplicate(Request $request, Closure $next): Response
    {
        $deadline = microtime(true) + self::MAX_POLL_MS / 1000;

        while (true) {
            $row = DB::table('idempotency_keys')
                ->where('user_id', $request->user()->id)
                ->where('key', $request->header('Idempotency-Key'))
                ->where('route_hash', sha1($request->method().'|'.$request->route()?->uri()))
                ->first();

            // Claim vanished - the original attempt failed and its key was
            // released. Reprocessing this retry is correct: the side-effect
            // never happened.
            if ($row === null) {
                return $this->processRetry($request, $next);
            }

            if ($row->status === 'complete') {
                return $this->replayStored($row);
            }

            // The twin is still running. An expired pending claim means the
            // original request died mid-flight before completing - cede the
            // key so this retry can execute.
            if (strtotime($row->expires_at) < time()) {
                DB::table('idempotency_keys')->where('id', $row->id)->delete();

                return $this->processRetry($request, $next);
            }

            if (microtime(true) >= $deadline) {
                return response()->json(['message' => 'Awaiting the previous identical submission to finish.'], 409, ['Retry-After' => '2']);
            }

            usleep(self::POLL_INTERVAL_MS * 1000);
        }
    }

    private function processRetry(Request $request, Closure $next): Response
    {
        try {
            return $this->runPipelineAndRecord($request, $next, $this->claim($request));
        } catch (QueryException) {
            // A twin claimed the key again in the tiny gap - loop back to the
            // poll/replay logic once more.
            return $this->handleDuplicate($request, $next);
        }
    }

    private function claim(Request $request): int
    {
        return DB::table('idempotency_keys')->insertGetId([
            'key' => $request->header('Idempotency-Key'),
            'user_id' => $request->user()->id,
            'route_hash' => sha1($request->method().'|'.$request->route()?->uri()),
            'status' => 'pending',
            'created_at' => now(),
            'expires_at' => now()->addSeconds(self::RETENTION_SECONDS),
        ]);
    }

    private function replayStored(object $row): JsonResponse
    {
        $body = json_decode($row->response_body, true);

        return response()->json(is_array($body) ? $body : ['message' => 'Replayed.'], (int) $row->response_status);
    }

    private function extractEntity(Response $response): array
    {
        $decoded = json_decode($response->getContent(), true);

        if (! is_array($decoded)) {
            return ['type' => null, 'id' => null];
        }

        if (isset($decoded['id'])) {
            return ['type' => null, 'id' => $decoded['id']];
        }

        foreach (['country', 'user', 'menu', 'form', 'button', 'role', 'message'] as $entity) {
            if (isset($decoded[$entity]['id'])) {
                return ['type' => $entity, 'id' => $decoded[$entity]['id']];
            }
        }

        return ['type' => null, 'id' => null];
    }
}

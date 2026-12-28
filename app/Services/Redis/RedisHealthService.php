<?php

namespace App\Services\Redis;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Throwable;

class RedisHealthService
{
    public function __construct(
        private readonly RedisCircuitBreaker $breaker,
    ) {}

    /** @return array<string,mixed> */
    public function status(): array
    {
        $connection = 'default';
        $cb = $this->breaker->state($connection);

        $probe = $this->probe($connection);

        // Determine actual Redis connectivity and circuit state from runtime, not config.
        $redisConnected = ($probe['redis_status'] ?? '') === 'CONNECTED';
        $circuitOpen = (($cb['state'] ?? 'closed') === 'open');

        // Fallback is active when Redis is unavailable OR circuit breaker is open.
        // This reflects actual runtime state, not static configuration.
        $fallbackActive = ! $redisConnected || $circuitOpen;

        // Check database fallback queue for pending jobs that need a DB worker.
        $dbPendingJobs = 0;
        try {
            $dbPendingJobs = (int) Queue::connection('database')->pendingSize('default');
        } catch (Throwable) {
            $dbPendingJobs = -1; // unknown
        }

        $result = [
            'redis_status' => $probe['redis_status'] ?? 'UNKNOWN',
            'redis_version' => $probe['redis_version'] ?? null,
            'connection' => $connection,
            'host' => config('database.redis.default.host'),
            'port' => config('database.redis.default.port'),
            'latency_ms' => $probe['latency_ms'] ?? null,
            'circuit_breaker' => $cb['state'] ?? 'closed',
            'circuit_open' => $circuitOpen,
            'last_success_at' => $cb['last_success_at'] ?? null,
            'last_failure_at' => $cb['last_failure_at'] ?? null,
            'last_error' => $probe['error'] ?? null,
            'session_backend' => config('session.driver'),
            'session_fallback_active' => $fallbackActive && config('session.driver') === 'redis',
            'cache_backend' => config('cache.default'),
            'cache_fallback_active' => $fallbackActive && in_array(config('cache.default'), ['resilient', 'failover', 'redis'], true),
            'queue_backend' => config('queue.default'),
            'queue_fallback_active' => $fallbackActive && config('queue.default') === 'failover',
            'queue_fallback_db_jobs_pending' => $dbPendingJobs,
            'fallback_active' => $fallbackActive,
            'memory' => $probe['memory'] ?? null,
            'error' => $probe['error'] ?? null,
            'pong' => $probe['pong'] ?? null,
        ];

        return $result;
    }

    /** @return array<string,mixed> */
    public function probe(string $connection = 'default'): array
    {
        $start = microtime(true);
        try {
            if (! $this->breaker->isAvailable($connection)) {
                return [
                    'redis_status' => 'UNAVAILABLE',
                    'error' => 'Circuit breaker open',
                    'circuit_breaker' => $this->breaker->state($connection)['state'] ?? 'open',
                ];
            }

            $redis = Redis::connection($connection);
            $pong = $redis->ping();
            $latency = (microtime(true) - $start) * 1000;
            $info = [];
            try {
                $info = $redis->info();
            } catch (Throwable) {
                $info = [];
            }

            $this->breaker->recordSuccess($connection);

            return [
                'redis_status' => 'CONNECTED',
                'latency_ms' => round($latency, 2),
                'redis_version' => is_array($info) ? ($info['redis_version'] ?? ($info['Server']['redis_version'] ?? null)) : null,
                'memory' => is_array($info) ? ($info['used_memory_human'] ?? ($info['Memory']['used_memory_human'] ?? null)) : null,
                'circuit_breaker' => $this->breaker->state($connection)['state'] ?? 'closed',
                'error' => null,
                'pong' => $pong,
            ];
        } catch (Throwable $e) {
            $this->breaker->recordFailure($connection, $e);
            RedisLogger::log($e, [
                'category' => 'REDIS_HEALTHCHECK_FAILED',
                'connection' => $connection,
                'operation' => 'PING/INFO',
                'host' => config("database.redis.{$connection}.host", config('database.redis.default.host')),
                'port' => config("database.redis.{$connection}.port", config('database.redis.default.port')),
                'circuit' => $this->breaker->state($connection)['state'] ?? 'open',
                'fallback' => 'n/a',
                'fallback_status' => 'n/a',
            ]);

            return [
                'redis_status' => 'UNAVAILABLE',
                'latency_ms' => round((microtime(true) - $start) * 1000, 2),
                'circuit_breaker' => $this->breaker->state($connection)['state'] ?? 'open',
                'error' => $e::class,
            ];
        }
    }

    public function redisAvailable(string $connection = 'default'): bool
    {
        if (! $this->breaker->isAvailable($connection)) {
            return false;
        }

        try {
            Redis::connection($connection)->ping();
            $this->breaker->recordSuccess($connection);

            return true;
        } catch (Throwable $e) {
            $this->breaker->recordFailure($connection, $e);

            return false;
        }
    }
}

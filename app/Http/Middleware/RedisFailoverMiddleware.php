<?php

namespace App\Http\Middleware;

use App\Services\Redis\RedisCircuitBreaker;
use App\Services\Redis\RedisLogger;
use App\Services\Redis\ResilientSessionHandler;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RedisFailoverMiddleware
{
    public function __construct(
        private readonly RedisCircuitBreaker $breaker,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('redis_resilience.enabled', true)) {
            return $next($request);
        }

        $this->applySessionFailover($request);

        try {
            return $next($request);
        } catch (Throwable $e) {
            if ($this->isRedisException($e) && $this->usesRedisSession()) {
                $this->breaker->recordFailure('default', $e);
                RedisLogger::log($e, [
                    'category' => 'REDIS_REQUEST_FAILURE',
                    'connection' => 'default',
                    'operation' => 'request.handle',
                    'host' => config('database.redis.default.host'),
                    'port' => config('database.redis.default.port'),
                    'circuit' => $this->breaker->state('default')['state'] ?? 'open',
                    'fallback' => strtoupper((string) config('redis_resilience.fallbacks.session_driver', 'database')),
                    'fallback_status' => 'NOT_RETRIED',
                    'request_id' => $request->headers->get('X-Request-Id'),
                    'route' => $request->path(),
                    'user_id' => $request->user()?->id,
                ]);
            }

            throw $e;
        }
    }

    private function applySessionFailover(Request $request): void
    {
        if (! $this->usesRedisSession()) {
            return;
        }

        try {
            $manager = app('session');
            /** @var Store $store */
            $store = $manager->driver('redis');
            $handler = $store->getHandler();

            if ($handler instanceof ResilientSessionHandler) {
                app()->instance('session.store', $store);
                $manager->setDefaultDriver('redis');

                return;
            }

            // Lazy fallback resolver: only creates the DB fallback handler when Redis actually fails.
            // This avoids upfront database connection errors when Redis is healthy.
            $fallbackDriver = (string) config('redis_resilience.fallbacks.session_driver', 'database');
            if ($fallbackDriver === 'redis' || $fallbackDriver === 'resilient_redis') {
                $fallbackDriver = 'database';
            }

            $fallbackResolver = function () use ($manager, $fallbackDriver): \SessionHandlerInterface {
                $store = $manager->driver($fallbackDriver);

                return $store->getHandler();
            };

            $wrapped = new ResilientSessionHandler(
                primary: $handler,
                fallbackResolver: $fallbackResolver,
                breaker: $this->breaker,
                connection: 'default',
                fallbackName: $fallbackDriver,
            );

            $store->setHandler($wrapped);
            app()->instance('session.store', $store);
            $manager->setDefaultDriver('redis');
        } catch (Throwable $e) {
            // If wrapping fails (e.g., Redis driver unavailable), log and continue with primary.
            // Do NOT force database session here — that would also fail if DB is misconfigured.
            // Redis errors during request handling are caught by handle() and recorded.
            $this->breaker->recordFailure('default', $e);
            RedisLogger::log($e, [
                'category' => 'REDIS_SESSION_WRAP_FAILED',
                'connection' => 'default',
                'operation' => 'session.wrap',
                'host' => config('database.redis.default.host'),
                'port' => config('database.redis.default.port'),
                'circuit' => $this->breaker->state('default')['state'] ?? 'unknown',
                'fallback' => 'NONE',
                'fallback_status' => 'SKIPPED',
                'request_id' => $request->headers->get('X-Request-Id'),
                'route' => $request->path(),
                'user_id' => $request->user()?->id,
            ]);
        }
    }

    private function usesRedisSession(): bool
    {
        return (string) config('session.driver') === 'redis';
    }

    private function isRedisException(Throwable $e): bool
    {
        $message = $e->getMessage();
        $class = $e::class;
        foreach (['Predis\\', 'RedisException', 'Relay\\'] as $needle) {
            if (str_contains($class, $needle)) {
                return true;
            }
        }

        return str_contains($message, 'Redis') || str_contains($message, 'Connection refused') || (str_contains($message, 'socket') && str_contains(strtolower($message), 'redis'));
    }
}

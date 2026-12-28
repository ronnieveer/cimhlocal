<?php

namespace App\Services\Redis;

use Closure;
use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Throwable;

class ResilientRedisStore implements LockProvider, Store
{
    public function __construct(
        private readonly Repository $primary,
        private readonly Repository $fallback,
        private readonly RedisCircuitBreaker $breaker,
        private readonly string $connection = 'default',
        private readonly string $fallbackName = 'database',
    ) {}

    public function get($key)
    {
        return $this->call('cache.get', function () use ($key) {
            return $this->primary->get($key);
        }, function () use ($key) {
            return $this->fallback->get($key);
        }, null);
    }

    public function many(array $keys)
    {
        return $this->call('cache.many', fn () => $this->primary->many($keys), fn () => $this->fallback->many($keys), []);
    }

    public function put($key, $value, $seconds)
    {
        return $this->call('cache.put', function () use ($key, $value, $seconds) {
            return $this->primary->put($key, $value, $seconds);
        }, function () use ($key, $value, $seconds) {
            return $this->fallback->put($key, $value, $seconds);
        }, false);
    }

    public function putMany(array $values, $seconds)
    {
        return $this->call('cache.putMany', fn () => $this->primary->putMany($values, $seconds), fn () => $this->fallback->putMany($values, $seconds), false);
    }

    public function touch($key, $seconds)
    {
        // Best effort: try both stores.
        $primary = false;
        try {
            if ($this->breaker->isAvailable($this->connection)) {
                $primary = (bool) $this->primary->getStore()->touch($key, $seconds);
                $this->breaker->recordSuccess($this->connection);
            }
        } catch (Throwable $e) {
            $this->breaker->recordFailure($this->connection, $e);
            $this->log($e, 'cache.touch', strtoupper($this->fallbackName), 'ATTEMPTING');
        }

        try {
            $fallback = (bool) $this->fallback->getStore()->touch($key, $seconds);

            return $primary || $fallback;
        } catch (Throwable $e) {
            $this->log($e, 'cache.touch.fallback', 'NONE', 'FAILED');

            return $primary;
        }
    }

    public function increment($key, $value = 1)
    {
        return $this->call('cache.increment', fn () => $this->primary->increment($key, $value), function () use ($key, $value) {
            $result = $this->fallback->increment($key, $value);
            if ($result === false) {
                // Database store can return false when key doesn't exist; initialize safely.
                $this->fallback->forever($key, 0);
                $result = $this->fallback->increment($key, $value);

                return $result === false ? (int) $value : $result;
            }

            return $result;
        }, false);
    }

    public function decrement($key, $value = 1)
    {
        return $this->call('cache.decrement', fn () => $this->primary->decrement($key, $value), function () use ($key, $value) {
            $result = $this->fallback->decrement($key, $value);
            if ($result === false) {
                $this->fallback->forever($key, 0);
                $result = $this->fallback->decrement($key, $value);

                return $result === false ? 0 - (int) $value : $result;
            }

            return $result;
        }, false);
    }

    public function forever($key, $value)
    {
        return $this->call('cache.forever', fn () => $this->primary->forever($key, $value), fn () => $this->fallback->forever($key, $value), false);
    }

    public function forget($key)
    {
        // Best effort: try both so stale fallback/primary doesn't linger.
        $primaryOk = true;
        $result = false;
        try {
            if ($this->breaker->isAvailable($this->connection)) {
                $result = $this->primary->forget($key);
                $this->breaker->recordSuccess($this->connection);
            } else {
                $primaryOk = false;
            }
        } catch (Throwable $e) {
            $primaryOk = false;
            $this->breaker->recordFailure($this->connection, $e);
            $this->log($e, 'cache.forget', 'FALLBACK', 'ATTEMPTING');
        }

        try {
            $fallbackResult = $this->fallback->forget($key);

            return $primaryOk ? $result : $fallbackResult;
        } catch (Throwable $e) {
            $this->log($e, 'cache.forget.fallback', 'NONE', 'FAILED');
            if (! $primaryOk) {
                throw $e;
            }

            return $result;
        }
    }

    public function flush()
    {
        $ok = false;
        try {
            if ($this->breaker->isAvailable($this->connection)) {
                $ok = $this->primary->flush();
                $this->breaker->recordSuccess($this->connection);
            }
        } catch (Throwable $e) {
            $this->breaker->recordFailure($this->connection, $e);
            $this->log($e, 'cache.flush', 'FALLBACK', 'ATTEMPTING');
        }

        try {
            $fallbackOk = $this->fallback->flush();

            return $ok || $fallbackOk;
        } catch (Throwable $e) {
            $this->log($e, 'cache.flush.fallback', 'NONE', 'FAILED');

            return $ok;
        }
    }

    public function getPrefix()
    {
        try {
            $store = $this->primary->getStore();
            if (method_exists($store, 'getPrefix')) {
                return $store->getPrefix();
            }
        } catch (Throwable) {
        }
        $store = $this->fallback->getStore();

        return method_exists($store, 'getPrefix') ? $store->getPrefix() : '';
    }

    public function lock($name, $seconds = 0, $owner = null)
    {
        $primaryLock = $this->resolveLock($this->primary, $name, $seconds, $owner);
        $fallbackLock = $this->resolveLock($this->fallback, $name, $seconds, $owner);

        return new ResilientCacheLock($primaryLock, $fallbackLock, $this->breaker, $this->connection, $this->fallbackName);
    }

    public function restoreLock($name, $owner)
    {
        return $this->lock($name, 0, $owner);
    }

    public function setConnection($connection)
    {
        try {
            if ($this->primary->getStore() instanceof RedisStore) {
                $this->primary->getStore()->setConnection($connection);
            }
        } catch (Throwable) {
        }
    }

    public function setPrefix($prefix)
    {
        try {
            $store = $this->primary->getStore();
            if (method_exists($store, 'setPrefix')) {
                $store->setPrefix($prefix);
            }
        } catch (Throwable) {
        }
    }

    private function resolveLock(Repository $repository, string $name, int $seconds, ?string $owner)
    {
        $store = $repository->getStore();
        if (! $store instanceof LockProvider) {
            throw new \RuntimeException('Cache store ['.get_class($store).'] does not support locks.');
        }

        return $store->lock($name, $seconds, $owner);
    }

    private function call(string $operation, Closure $primary, Closure $fallback, mixed $default)
    {
        if ($this->breaker->isAvailable($this->connection)) {
            try {
                $result = $primary();
                $this->breaker->recordSuccess($this->connection);

                return $result;
            } catch (Throwable $e) {
                $this->breaker->recordFailure($this->connection, $e);
                $this->log($e, $operation, strtoupper($this->fallbackName), 'ATTEMPTING');
                // fall through to fallback
            }
        } else {
            $this->log(new \RuntimeException('Redis circuit breaker open'), $operation, strtoupper($this->fallbackName), 'ATTEMPTING', 'warning', 'REDIS_CIRCUIT_OPEN');
        }

        try {
            $result = $fallback();
            $this->log(new \RuntimeException('Redis operation fell back'), $operation, strtoupper($this->fallbackName), 'SUCCESS', 'warning', 'REDIS_FALLBACK_USED');

            return $result;
        } catch (Throwable $e) {
            $this->log($e, $operation.'.fallback', 'NONE', 'FAILED');
            // For cache, degrade gracefully for reads; for writes return false/default.
            if (str_contains($operation, 'get') || str_contains($operation, 'many')) {
                return $default;
            }
            if (str_contains($operation, 'put') || str_contains($operation, 'increment') || str_contains($operation, 'decrement') || str_contains($operation, 'forever') || str_contains($operation, 'flush')) {
                return false;
            }

            return $default;
        }
    }

    private function log(Throwable $e, string $operation, string $fallback, string $fallbackStatus, string $level = 'error', string $category = 'REDIS_CACHE_ERROR'): void
    {
        RedisLogger::log($e, [
            'level' => $level,
            'category' => $category,
            'connection' => $this->connection,
            'operation' => $operation,
            'host' => config("database.redis.{$this->connection}.host", config('database.redis.default.host')),
            'port' => config("database.redis.{$this->connection}.port", config('database.redis.default.port')),
            'circuit' => $this->breaker->state($this->connection)['state'] ?? 'unknown',
            'fallback' => $fallback,
            'fallback_status' => $fallbackStatus,
            'request_id' => request()?->headers->get('X-Request-Id'),
            'route' => request()?->path(),
            'user_id' => auth()->id(),
        ]);
    }
}

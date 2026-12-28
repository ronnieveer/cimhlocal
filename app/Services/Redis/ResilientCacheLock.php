<?php

namespace App\Services\Redis;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Throwable;

class ResilientCacheLock implements Lock
{
    public function __construct(
        private readonly Lock $primary,
        private readonly Lock $fallback,
        private readonly RedisCircuitBreaker $breaker,
        private readonly string $connection = 'default',
        private readonly string $fallbackName = 'database',
    ) {}

    public function get($callback = null)
    {
        if ($this->acquire()) {
            try {
                if ($callback === null) {
                    return true;
                }

                return tap($callback(), fn () => $this->release());
            } finally {
                if ($callback !== null) {
                    // release already attempted in tap; no-op
                }
            }
        }

        return false;
    }

    public function block($seconds, $callback = null)
    {
        $starting = $this->currentTime();
        $seconds = max(0, $seconds);

        while (! $this->acquire()) {
            if ($this->currentTime() - $starting >= $seconds) {
                throw new LockTimeoutException;
            }
            usleep(250 * 1000);
        }

        if (is_callable($callback)) {
            try {
                return $callback();
            } finally {
                $this->release();
            }
        }

        return true;
    }

    public function acquire(): bool
    {
        if ($this->breaker->isAvailable($this->connection)) {
            try {
                $result = (bool) $this->primary->acquire();
                $this->breaker->recordSuccess($this->connection);

                return $result;
            } catch (Throwable $e) {
                $this->breaker->recordFailure($this->connection, $e);
                $this->log($e, 'cache.lock.acquire', 'ATTEMPTING');
            }
        }

        try {
            $result = (bool) $this->fallback->acquire();
            $this->log(new \RuntimeException('Lock acquire fell back'), 'cache.lock.acquire', 'SUCCESS', 'warning', 'REDIS_CACHE_FALLBACK_USED');

            return $result;
        } catch (Throwable $e) {
            $this->log($e, 'cache.lock.acquire.fallback', 'FAILED');

            return false;
        }
    }

    public function release(): bool
    {
        $released = false;

        if ($this->breaker->isAvailable($this->connection)) {
            try {
                $released = (bool) $this->primary->release();
                $this->breaker->recordSuccess($this->connection);
            } catch (Throwable $e) {
                $this->breaker->recordFailure($this->connection, $e);
                $this->log($e, 'cache.lock.release', 'ATTEMPTING');
            }
        }

        try {
            $fallbackReleased = (bool) $this->fallback->release();

            return $released || $fallbackReleased;
        } catch (Throwable $e) {
            $this->log($e, 'cache.lock.release.fallback', 'FAILED');

            return $released;
        }
    }

    public function owner(): string
    {
        try {
            return $this->primary->owner();
        } catch (Throwable) {
            return $this->fallback->owner();
        }
    }

    public function forceRelease(): void
    {
        try {
            if ($this->breaker->isAvailable($this->connection)) {
                $this->primary->forceRelease();
                $this->breaker->recordSuccess($this->connection);
            }
        } catch (Throwable $e) {
            $this->breaker->recordFailure($this->connection, $e);
        }

        try {
            $this->fallback->forceRelease();
        } catch (Throwable $e) {
            $this->log($e, 'cache.lock.forceRelease.fallback', 'FAILED');
        }
    }

    protected function currentTime(): int
    {
        return time();
    }

    private function log(Throwable $e, string $operation, string $fallbackStatus, string $level = 'error', string $category = 'REDIS_CACHE_ERROR'): void
    {
        RedisLogger::log($e, [
            'level' => $level,
            'category' => $category,
            'connection' => $this->connection,
            'operation' => $operation,
            'host' => config("database.redis.{$this->connection}.host", config('database.redis.default.host')),
            'port' => config("database.redis.{$this->connection}.port", config('database.redis.default.port')),
            'circuit' => $this->breaker->state($this->connection)['state'] ?? 'unknown',
            'fallback' => strtoupper($this->fallbackName),
            'fallback_status' => $fallbackStatus,
            'request_id' => request()?->headers->get('X-Request-Id'),
            'route' => request()?->path(),
            'user_id' => auth()->id(),
        ]);
    }
}

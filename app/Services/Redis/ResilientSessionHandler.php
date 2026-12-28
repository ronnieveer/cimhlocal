<?php

namespace App\Services\Redis;

use SessionHandlerInterface;
use Throwable;

/**
 * Session handler that prefers Redis but fails over to a secondary handler (DB/file) on Redis errors.
 *
 * Important: session failover is not seamless for existing Redis-stored sessions. When Redis becomes
 * unavailable, requests may use fallback storage; users whose active session exists only in Redis may need to log in again.
 * This avoids total auth outage and unsafe request retries.
 *
 * The fallback resolver is lazy: it is only invoked when Redis actually fails, avoiding
 * upfront database connection errors when Redis is healthy.
 */
class ResilientSessionHandler implements SessionHandlerInterface
{
    public function __construct(
        private readonly SessionHandlerInterface $primary,
        private readonly \Closure $fallbackResolver,
        private readonly RedisCircuitBreaker $breaker,
        private readonly string $connection = 'default',
        private readonly string $fallbackName = 'database',
    ) {}

    public function open(string $path, string $name): bool
    {
        $primary = false;
        $fallback = false;

        if ($this->breaker->isAvailable($this->connection)) {
            try {
                $primary = (bool) $this->primary->open($path, $name);
                $this->breaker->recordSuccess($this->connection);
            } catch (Throwable $e) {
                $this->breaker->recordFailure($this->connection, $e);
                $this->log($e, 'session.open', 'FALLBACK', 'ATTEMPTING');
            }
        }

        try {
            $fallbackHandler = ($this->fallbackResolver)();
            $fallback = (bool) $fallbackHandler->open($path, $name);
        } catch (Throwable $e) {
            $this->log($e, 'session.open.fallback', 'NONE', 'FAILED');
        }

        return $primary || $fallback;
    }

    public function close(): bool
    {
        $primary = false;
        $fallback = false;

        try {
            if ($this->breaker->isAvailable($this->connection)) {
                $primary = (bool) $this->primary->close();
                $this->breaker->recordSuccess($this->connection);
            }
        } catch (Throwable $e) {
            $this->breaker->recordFailure($this->connection, $e);
            $this->log($e, 'session.close', 'FALLBACK', 'ATTEMPTING');
        }

        try {
            $fallbackHandler = ($this->fallbackResolver)();
            $fallback = (bool) $fallbackHandler->close();
        } catch (Throwable $e) {
            $this->log($e, 'session.close.fallback', 'NONE', 'FAILED');
        }

        return $primary || $fallback;
    }

    public function read(string $id): string|false
    {
        $primaryData = '';
        $primaryOk = false;

        if ($this->breaker->isAvailable($this->connection)) {
            try {
                $data = $this->primary->read($id);
                $primaryOk = true;
                $this->breaker->recordSuccess($this->connection);
                $primaryData = $data === false ? '' : (string) $data;
                if ($primaryData !== '') {
                    return $primaryData;
                }
            } catch (Throwable $e) {
                $this->breaker->recordFailure($this->connection, $e);
                $this->log($e, 'session.read', 'FALLBACK', 'ATTEMPTING');
            }
        } else {
            $this->log(new \RuntimeException('Redis circuit breaker open'), 'session.read', strtoupper($this->fallbackName), 'ATTEMPTING', 'warning', 'REDIS_CIRCUIT_OPEN');
        }

        try {
            $fallbackHandler = ($this->fallbackResolver)();
            $data = $fallbackHandler->read($id);
            $fallbackData = $data === false ? '' : (string) $data;

            // Heal primary if it is available but was missing data (post-outage recovery).
            if ($primaryOk && $fallbackData !== '') {
                try {
                    $this->primary->write($id, $fallbackData);
                    $this->breaker->recordSuccess($this->connection);
                } catch (Throwable $e) {
                    $this->breaker->recordFailure($this->connection, $e);
                }
            }

            if (! $primaryOk && $fallbackData !== '') {
                $this->log(new \RuntimeException('Session read fell back'), 'session.read', strtoupper($this->fallbackName), 'SUCCESS', 'warning', 'REDIS_SESSION_FALLBACK_USED');
            }

            return $fallbackData;
        } catch (Throwable $e) {
            $this->log($e, 'session.read.fallback', 'NONE', 'FAILED');

            return $primaryData;
        }
    }

    public function write(string $id, string $data): bool
    {
        $primaryOk = false;
        $primaryResult = false;

        if ($this->breaker->isAvailable($this->connection)) {
            try {
                $primaryResult = (bool) $this->primary->write($id, $data);
                $primaryOk = $primaryResult;
                $this->breaker->recordSuccess($this->connection);
            } catch (Throwable $e) {
                $this->breaker->recordFailure($this->connection, $e);
                $this->log($e, 'session.write', 'FALLBACK', 'ATTEMPTING');
            }
        }

        // Best-effort dual-write to fallback to keep a recovery copy and survive outages/restarts.
        try {
            $fallbackHandler = ($this->fallbackResolver)();
            $fallbackResult = (bool) $fallbackHandler->write($id, $data);
            if (! $primaryOk) {
                $this->log(new \RuntimeException('Session write fell back'), 'session.write', strtoupper($this->fallbackName), $fallbackResult ? 'SUCCESS' : 'FAILED', 'warning', 'REDIS_SESSION_FALLBACK_USED');
            }

            return $primaryOk ? $primaryResult : $fallbackResult;
        } catch (Throwable $e) {
            $this->log($e, 'session.write.fallback', 'NONE', 'FAILED');

            return $primaryOk ? $primaryResult : false;
        }
    }

    public function destroy(string $id): bool
    {
        $ok = false;
        try {
            if ($this->breaker->isAvailable($this->connection)) {
                $ok = (bool) $this->primary->destroy($id);
                $this->breaker->recordSuccess($this->connection);
            }
        } catch (Throwable $e) {
            $this->breaker->recordFailure($this->connection, $e);
            $this->log($e, 'session.destroy', 'FALLBACK', 'ATTEMPTING');
        }

        try {
            $fallbackHandler = ($this->fallbackResolver)();
            $fallbackOk = (bool) $fallbackHandler->destroy($id);

            return $ok || $fallbackOk;
        } catch (Throwable $e) {
            $this->log($e, 'session.destroy.fallback', 'NONE', 'FAILED');

            return $ok;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        // GC fallback store (DB). Redis uses TTL.
        try {
            $fallbackHandler = ($this->fallbackResolver)();
            $result = $fallbackHandler->gc($max_lifetime);

            return $result === false ? 0 : $result;
        } catch (Throwable $e) {
            $this->log($e, 'session.gc', 'NONE', 'FAILED');

            return 0;
        }
    }

    private function log(Throwable $e, string $operation, string $fallback, string $fallbackStatus, string $level = 'error', string $category = 'REDIS_SESSION_ERROR'): void
    {
        $host = null;
        $port = null;
        try {
            if (function_exists('config')) {
                $host = config("database.redis.{$this->connection}.host", config('database.redis.default.host'));
                $port = config("database.redis.{$this->connection}.port", config('database.redis.default.port'));
            }
        } catch (Throwable) {
        }

        $route = null;
        $requestId = null;
        $userId = null;
        try {
            if (function_exists('request')) {
                $req = request();
                $route = $req?->path();
                $requestId = $req?->headers->get('X-Request-Id');
            }
        } catch (Throwable) {
        }
        try {
            if (function_exists('auth')) {
                $userId = auth()->id();
            }
        } catch (Throwable) {
        }

        RedisLogger::log($e, [
            'level' => $level,
            'category' => $category,
            'connection' => $this->connection,
            'operation' => $operation,
            'host' => $host,
            'port' => $port,
            'circuit' => $this->breaker->state($this->connection)['state'] ?? 'unknown',
            'fallback' => $fallback,
            'fallback_status' => $fallbackStatus,
            'request_id' => $requestId,
            'route' => $route,
            'user_id' => $userId,
        ]);
    }
}

<?php

namespace App\Services\Redis;

use DateTimeImmutable;
use DateTimeZone;

/**
 * File-backed circuit breaker for Redis.
 *
 * Stored on local disk (not Redis) so it works during Redis outages and is
 * visible across FrankenPHP workers/processes on the same host.
 */
class RedisCircuitBreaker
{
    public const CLOSED = 'closed';

    public const OPEN = 'open';

    public const HALF_OPEN = 'half_open';

    public function __construct(private readonly ?string $path = null) {}

    public function isAvailable(string $connection = 'default'): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        $state = $this->state($connection);
        $status = (string) ($state['state'] ?? self::CLOSED);

        if ($status !== self::OPEN) {
            return true;
        }

        $openUntil = (int) ($state['open_until'] ?? 0);
        if ($openUntil > 0 && time() >= $openUntil) {
            $this->markHalfOpen($connection);

            return true; // allow one probe
        }

        return false;
    }

    public function shouldProbe(string $connection = 'default', ?int $intervalSeconds = null): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $intervalSeconds ??= $this->probeIntervalSeconds();
        $state = $this->state($connection);
        $status = (string) ($state['state'] ?? self::CLOSED);

        if ($status === self::HALF_OPEN) {
            return true;
        }

        if ($status === self::OPEN) {
            $openUntil = (int) ($state['open_until'] ?? 0);

            return $openUntil > 0 && time() >= $openUntil;
        }

        $lastProbeAt = isset($state['last_probe_at']) ? strtotime((string) $state['last_probe_at']) : false;
        if ($lastProbeAt === false) {
            return true;
        }

        return (time() - $lastProbeAt) >= max(1, $intervalSeconds);
    }

    /** @return array<string, mixed> */
    public function state(string $connection = 'default'): array
    {
        $all = $this->readAll();

        return array_merge($this->defaultState(), $all[$connection] ?? []);
    }

    public function recordProbe(string $connection = 'default'): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->mutate(function (array $all) use ($connection): array {
            $state = array_merge($this->defaultState(), $all[$connection] ?? []);
            $state['last_probe_at'] = $this->now();
            $all[$connection] = $state;

            return $all;
        });
    }

    public function recordSuccess(string $connection = 'default'): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->mutate(function (array $all) use ($connection): array {
            $all[$connection] = array_merge($this->defaultState(), $all[$connection] ?? [], [
                'state' => self::CLOSED,
                'failures' => 0,
                'opened_at' => null,
                'open_until' => null,
                'last_success_at' => $this->now(),
                'last_probe_at' => $this->now(),
                'last_error' => null,
            ]);

            return $all;
        });
    }

    public function recordFailure(string $connection = 'default', ?\Throwable $e = null): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->mutate(function (array $all) use ($connection, $e): array {
            $state = array_merge($this->defaultState(), $all[$connection] ?? []);
            $failures = ((int) ($state['failures'] ?? 0)) + 1;
            $threshold = $this->failureThreshold();
            $cooldown = $this->cooldownSeconds();
            $nowTs = time();
            $newState = $failures >= $threshold ? self::OPEN : (string) ($state['state'] ?? self::CLOSED);

            $all[$connection] = array_merge($state, [
                'state' => $newState,
                'failures' => $failures,
                'opened_at' => $newState === self::OPEN ? ($state['opened_at'] ?? $this->now()) : ($state['opened_at'] ?? null),
                'open_until' => $newState === self::OPEN ? $nowTs + $cooldown : ($state['open_until'] ?? null),
                'last_failure_at' => $this->now(),
                'last_probe_at' => $this->now(),
                'last_error' => $e ? $this->safeError($e) : ($state['last_error'] ?? null),
            ]);

            return $all;
        });
    }

    public function markHalfOpen(string $connection = 'default'): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->mutate(function (array $all) use ($connection): array {
            $state = array_merge($this->defaultState(), $all[$connection] ?? []);
            $all[$connection] = array_merge($state, [
                'state' => self::HALF_OPEN,
                'open_until' => null,
                'last_probe_at' => $this->now(),
            ]);

            return $all;
        });
    }

    public function reset(string $connection = 'default'): void
    {
        $this->mutate(function (array $all) use ($connection): array {
            $all[$connection] = $this->defaultState();

            return $all;
        });
    }

    /** @return array<string, mixed> */
    private function defaultState(): array
    {
        return [
            'state' => self::CLOSED,
            'failures' => 0,
            'opened_at' => null,
            'open_until' => null,
            'last_failure_at' => null,
            'last_success_at' => null,
            'last_probe_at' => null,
            'last_error' => null,
        ];
    }

    private function enabled(): bool
    {
        return (bool) $this->config('redis_resilience.circuit_breaker.enabled', true);
    }

    private function failureThreshold(): int
    {
        return max(1, (int) $this->config('redis_resilience.circuit_breaker.failure_threshold', 3));
    }

    private function cooldownSeconds(): int
    {
        return max(1, (int) $this->config('redis_resilience.circuit_breaker.cooldown_seconds', 15));
    }

    private function probeIntervalSeconds(): int
    {
        return max(1, (int) $this->config('redis_resilience.circuit_breaker.probe_interval_seconds', 5));
    }

    private function path(): string
    {
        $default = sys_get_temp_dir().DIRECTORY_SEPARATOR.'redis-circuit-breaker.json';
        if (function_exists('storage_path')) {
            try {
                $default = storage_path('framework/cache/redis-circuit-breaker.json');
            } catch (\Throwable) {
                // Keep temp fallback when Laravel app/container is not fully bootstrapped.
            }
        }

        return $this->path ?: (string) $this->config('redis_resilience.circuit_breaker.path', $default);
    }

    /** @return array<string, array<string,mixed>> */
    private function readAll(): array
    {
        $path = $this->path();
        if (! is_file($path)) {
            return [];
        }

        try {
            $raw = @file_get_contents($path);
            if (! is_string($raw) || $raw === '') {
                return [];
            }
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  callable(array<string, array<string,mixed>>): array<string, array<string,mixed>>  $callback
     */
    private function mutate(callable $callback): void
    {
        $path = $this->path();
        $dir = dirname($path);
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $lockPath = $path.'.lock';
        $lock = @fopen($lockPath, 'c+');
        if ($lock === false) {
            $all = $callback($this->readAll());
            $this->writeAll($path, $all);

            return;
        }

        try {
            @flock($lock, LOCK_EX);
            $all = $callback($this->readAll());
            $this->writeAll($path, $all);
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /** @param array<string, array<string,mixed>> $all */
    private function writeAll(string $path, array $all): void
    {
        $tmp = $path.'.tmp.'.bin2hex(random_bytes(4));
        $json = json_encode($all, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }
        @file_put_contents($tmp, $json, LOCK_EX);
        @rename($tmp, $path);
    }

    private function safeError(\Throwable $e): string
    {
        $message = mb_substr($e->getMessage(), 0, 300);

        return $e::class.': '.$message;
    }

    private function now(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DateTimeImmutable::ATOM);
    }

    private function config(string $key, mixed $default = null): mixed
    {
        if (function_exists('config')) {
            try {
                return config($key, $default);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $default;
    }
}

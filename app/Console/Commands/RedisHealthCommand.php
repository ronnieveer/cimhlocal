<?php

namespace App\Console\Commands;

use App\Services\Redis\RedisHealthService;
use Illuminate\Console\Command;

class RedisHealthCommand extends Command
{
    protected $signature = 'redis:health {--json : Output JSON}';

    protected $description = 'Show Redis connectivity, latency, circuit breaker and fallback status';

    public function handle(RedisHealthService $health): int
    {
        $status = $health->status();

        if ($this->option('json')) {
            $this->line(json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $status['redis_status'] === 'CONNECTED' ? self::SUCCESS : self::FAILURE;
        }

        $connected = ($status['redis_status'] ?? '') === 'CONNECTED';
        $this->line('Redis Status: '.($connected ? 'CONNECTED' : 'UNAVAILABLE'));
        $this->line('Redis Version: '.($status['redis_version'] ?? 'unknown'));
        $this->line('Connection: '.($status['connection'] ?? 'default'));
        $this->line('Latency: '.($status['latency_ms'] !== null ? $status['latency_ms'].' ms' : 'n/a'));
        $this->line('Circuit Breaker: '.strtoupper((string) ($status['circuit_breaker'] ?? 'unknown')));
        $this->line('Session Backend: '.strtoupper((string) ($status['session_driver'] ?? 'unknown')));
        $this->line('Cache Backend: '.strtoupper((string) ($status['cache_store'] ?? 'unknown')));
        $this->line('Queue Backend: '.strtoupper((string) ($status['queue_connection'] ?? 'unknown')));
        $this->line('Fallback Active: '.(! empty($status['fallback_active']) ? 'YES' : 'NO'));
        if (! empty($status['last_success_at'])) {
            $this->line('Last Success: '.$status['last_success_at']);
        }
        if (! empty($status['last_failure_at'])) {
            $this->line('Last Failure: '.$status['last_failure_at']);
        }
        if (! empty($status['error'])) {
            $this->line('Last Error: '.$status['error']);
        }

        return $connected ? self::SUCCESS : self::FAILURE;
    }
}

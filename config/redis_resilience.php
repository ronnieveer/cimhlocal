<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Redis Resilience / Fail-safe
    |--------------------------------------------------------------------------
    | Controls connection resilience, circuit breaker, fallbacks and logging.
    | Designed so CIMH remains operational when Redis is unavailable.
    */
    'enabled' => env('REDIS_RESILIENCE_ENABLED', true),

    'circuit_breaker' => [
        'enabled' => env('REDIS_CIRCUIT_BREAKER_ENABLED', true),
        // Consecutive failures before opening the circuit.
        'failure_threshold' => (int) env('REDIS_CIRCUIT_BREAKER_FAILURE_THRESHOLD', 3),
        // Seconds to keep circuit open before allowing a probe (half-open).
        'cooldown_seconds' => (int) env('REDIS_CIRCUIT_BREAKER_COOLDOWN_SECONDS', 15),
        // File-backed state (NOT Redis) so it works during outages and across workers.
        'path' => storage_path('framework/cache/redis-circuit-breaker.json'),
    ],

    'timeouts' => [
        // These are documentation/default knobs; actual Redis client timeouts are in config/database.php.
        'connect_timeout' => (float) env('REDIS_TIMEOUT', 1.5),
        'read_timeout' => (float) env('REDIS_READ_TIMEOUT', 1.5),
    ],

    'fallbacks' => [
        // Cache fallback store used when Redis cache fails (must be reliable/non-Redis).
        'cache_store' => env('REDIS_FALLBACK_CACHE_STORE', 'database'),
        // Session fallback driver used when Redis sessions fail.
        'session_driver' => env('REDIS_FALLBACK_SESSION_DRIVER', 'database'),
        // Queue connection used when Redis queue dispatch fails for NEW jobs.
        'queue_connection' => env('REDIS_FALLBACK_QUEUE_CONNECTION', 'database'),
    ],

    'logging' => [
        'channel' => env('REDIS_LOG_CHANNEL', 'redis'),
        'directory' => storage_path('logs/redis'),
        // Date-wise file pattern; {date} is replaced with Y-m-d. File is created lazily on first error.
        'file_pattern' => 'redis-{date}.log',
        'retention_days' => (int) env('REDIS_LOG_RETENTION_DAYS', 30),
    ],
];

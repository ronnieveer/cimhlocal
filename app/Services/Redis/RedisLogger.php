<?php

namespace App\Services\Redis;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RedisLogger
{
    public static function log(\Throwable $e, array $context = []): void
    {
        if (! (bool) self::configValue('redis_resilience.enabled', true)) {
            return;
        }

        $channel = (string) self::configValue('redis_resilience.logging.channel', 'redis');
        $level = strtolower((string) ($context['level'] ?? 'error'));
        $message = self::formatMessage($context + [
            'exception_class' => $e::class,
            'exception_message' => self::safeMessage($e),
        ]);

        $structured = [
            'redis_connection' => $context['connection'] ?? self::configValue('database.redis.default.host', 'default'),
            'operation' => $context['operation'] ?? 'unknown',
            'category' => $context['category'] ?? 'REDIS_ERROR',
            'fallback' => $context['fallback'] ?? 'none',
            'fallback_status' => $context['fallback_status'] ?? 'n/a',
            'circuit' => $context['circuit'] ?? 'unknown',
            'request_id' => $context['request_id'] ?? null,
            'route' => $context['route'] ?? null,
            'user_id' => $context['user_id'] ?? null,
            'environment' => self::environment(),
            'exception' => $e::class,
        ];

        try {
            $logger = Log::channel($channel);
            if (method_exists($logger, $level)) {
                $logger->{$level}($message, $structured);
            } else {
                $logger->error($message, $structured);
            }
        } catch (\Throwable) {
            // Never let logging break the app. Fall back to default log as last resort.
            try {
                Log::error($message, $structured);
            } catch (\Throwable) {
                // swallow
            }
        }
    }

    /** @param array<string,mixed> $context */
    public static function formatMessage(array $context): string
    {
        $ts = self::timestamp();
        $level = strtoupper((string) ($context['level'] ?? 'error'));
        $category = strtoupper((string) ($context['category'] ?? 'REDIS_ERROR'));

        $lines = [
            "[{$ts}]",
            "[{$level}]",
            "[{$category}]",
            '',
            'Connection: '.(string) ($context['connection'] ?? 'default'),
            'Operation: '.(string) ($context['operation'] ?? 'unknown'),
            'Host: '.(string) ($context['host'] ?? self::configValue('database.redis.default.host', '127.0.0.1')),
            'Port: '.(string) ($context['port'] ?? self::configValue('database.redis.default.port', 6379)),
            'Exception: '.(string) ($context['exception_class'] ?? 'unknown'),
            'Message: '.(string) ($context['exception_message'] ?? 'unknown'),
            'Circuit: '.(string) ($context['circuit'] ?? 'unknown'),
            'Fallback: '.(string) ($context['fallback'] ?? 'none'),
            'Fallback Status: '.(string) ($context['fallback_status'] ?? 'n/a'),
        ];

        if (! empty($context['request_id'])) {
            $lines[] = 'Request ID: '.(string) $context['request_id'];
        }
        if (! empty($context['route'])) {
            $lines[] = 'Route: '.(string) $context['route'];
        }
        if (! empty($context['job'])) {
            $lines[] = 'Job: '.(string) $context['job'];
        }
        if (! empty($context['user_id'])) {
            $lines[] = 'User ID: '.(string) $context['user_id'];
        }

        return implode(PHP_EOL, $lines);
    }

    private static function safeMessage(\Throwable $e): string
    {
        $msg = Str::of($e->getMessage())
            ->replaceMatches('/password\\s*=\\s*[^\\s]+/i', 'password=[REDACTED]')
            ->replaceMatches('/redis:\\/\\/[^@]+@/i', 'redis://[REDACTED]@')
            ->limit(500, '...')
            ->toString();

        return $msg;
    }

    private static function configValue(string $key, mixed $default = null): mixed
    {
        try {
            if (function_exists('config')) {
                return config($key, $default);
            }
        } catch (\Throwable) {
            // outside Laravel app/bootstrap context
        }

        return $default;
    }

    private static function timestamp(): string
    {
        try {
            if (function_exists('now')) {
                $tz = self::configValue('app.timezone', 'UTC');

                return now()->setTimezone($tz)->format('Y-m-d H:i:s P');
            }
        } catch (\Throwable) {
        }

        return date('Y-m-d H:i:s P');
    }

    private static function environment(): string
    {
        try {
            if (function_exists('app')) {
                $app = app();
                if (is_object($app) && method_exists($app, 'environment')) {
                    return (string) $app->environment();
                }
            }
        } catch (\Throwable) {
        }

        return 'unknown';
    }
}

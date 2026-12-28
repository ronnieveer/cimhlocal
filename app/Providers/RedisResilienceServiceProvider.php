<?php

namespace App\Providers;

use App\Services\Redis\RedisCircuitBreaker;
use App\Services\Redis\RedisHealthService;
use App\Services\Redis\RedisLogger;
use App\Services\Redis\ResilientRedisStore;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Events\CacheFailedOver;
use Illuminate\Cache\Repository;
use Illuminate\Queue\Events\QueueFailedOver;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Throwable;

class RedisResilienceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(config_path('redis_resilience.php'), 'redis_resilience');

        $this->app->singleton(RedisCircuitBreaker::class, fn () => new RedisCircuitBreaker);
        $this->app->singleton(RedisHealthService::class, fn ($app) => new RedisHealthService($app->make(RedisCircuitBreaker::class)));

        // Register cache driver early so CACHE_STORE=resilient works during bootstrap.
        $this->app->resolving('cache', function ($cacheManager): void {
            $this->registerResilientCacheDriver($cacheManager);
        });
    }

    public function boot(): void
    {
        $dir = (string) config('redis_resilience.logging.directory', storage_path('logs/redis'));
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        // In case cache manager was resolved before this provider registered the resolver.
        if ($this->app->bound('cache')) {
            try {
                $this->registerResilientCacheDriver($this->app->make('cache'));
            } catch (Throwable) {
                // ignore
            }
        }

        // Log queue failover events (no job payload).
        if (class_exists(QueueFailedOver::class)) {
            Event::listen(QueueFailedOver::class, function ($event): void {
                try {
                    $breaker = app(RedisCircuitBreaker::class);
                    $breaker->recordFailure('default', $event->exception ?? new \RuntimeException('Queue failed over'));
                    RedisLogger::log($event->exception ?? new \RuntimeException('Queue failed over'), [
                        'level' => 'warning',
                        'category' => 'REDIS_QUEUE_FAILOVER',
                        'connection' => $event->connectionName ?? 'redis',
                        'operation' => 'queue.failover',
                        'host' => config('database.redis.default.host'),
                        'port' => config('database.redis.default.port'),
                        'circuit' => $breaker->state('default')['state'] ?? 'unknown',
                        'fallback' => (string) config('redis_resilience.fallbacks.queue_connection', 'database'),
                        'fallback_status' => 'ACTIVE',
                        'job' => is_object($event->job ?? null) ? get_class($event->job) : null,
                    ]);
                } catch (Throwable) {
                }
            });
        }

        if (class_exists(CacheFailedOver::class)) {
            Event::listen(CacheFailedOver::class, function ($event): void {
                try {
                    $breaker = app(RedisCircuitBreaker::class);
                    $connection = is_string($event->storeName ?? null) ? $event->storeName : 'default';
                    $breaker->recordFailure($connection, new \RuntimeException('Cache failed over'));
                    RedisLogger::log(new \RuntimeException('Cache failed over'), [
                        'level' => 'warning',
                        'category' => 'REDIS_CACHE_FAILOVER',
                        'connection' => $connection,
                        'operation' => 'cache.failover',
                        'host' => config("database.redis.{$connection}.host", config('database.redis.default.host')),
                        'port' => config("database.redis.{$connection}.port", config('database.redis.default.port')),
                        'circuit' => $breaker->state($connection)['state'] ?? 'unknown',
                        'fallback' => 'configured_failover_store',
                        'fallback_status' => 'ACTIVE',
                    ]);
                } catch (Throwable) {
                }
            });
        }
    }

    private function registerResilientCacheDriver(mixed $cacheManager): void
    {
        if (! $cacheManager instanceof CacheManager && ! method_exists($cacheManager, 'extend')) {
            return;
        }

        // Avoid duplicate extension registration.
        try {
            $cacheManager->extend('resilient_redis', function ($app, array $config) {
                $primaryName = $config['primary'] ?? 'redis';
                $fallbackName = $config['fallback'] ?? (string) config('redis_resilience.fallbacks.cache_store', 'database');
                $primary = $app['cache']->store($primaryName);
                $fallback = $app['cache']->store($fallbackName);
                $breaker = $app->make(RedisCircuitBreaker::class);
                $store = new ResilientRedisStore(
                    primary: $primary,
                    fallback: $fallback,
                    breaker: $breaker,
                    connection: $config['connection'] ?? 'default',
                    fallbackName: $fallbackName,
                );

                $repository = new Repository($store);
                $repository->setEventDispatcher($app['events'] ?? null);

                return $repository;
            });
        } catch (Throwable) {
            // ignore
        }
    }
}

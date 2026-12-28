<?php

namespace Tests\Feature;

use App\Services\Redis\RedisCircuitBreaker;
use App\Services\Redis\ResilientRedisStore;
use Illuminate\Cache\Events\CacheFailedOver;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RedisCacheFailoverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('cache', function ($table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        Schema::create('cache_locks', function ($table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration');
        });

        Config::set('database.redis.client', 'predis');
        Config::set('database.redis.cache_broken', [
            'scheme' => 'tcp',
            'host' => '127.0.0.1',
            'username' => null,
            'password' => null,
            'port' => 6399, // closed port
            'database' => 2,
            'timeout' => 0.2,
            'read_timeout' => 0.2,
        ]);
        Config::set('cache.stores.redis_unavailable', [
            'driver' => 'redis',
            'connection' => 'cache_broken',
            'lock_connection' => 'cache_broken',
        ]);
        Config::set('cache.stores.database', [
            'driver' => 'database',
            'connection' => 'sqlite',
            'table' => 'cache',
            'lock_connection' => 'sqlite',
            'lock_table' => 'cache_locks',
        ]);
        Config::set('cache.stores.failover_test', [
            'driver' => 'failover',
            'stores' => ['redis_unavailable', 'database'],
        ]);

        $this->resetCacheManagers();
    }

    private function resetCacheManagers(): void
    {
        try {
            Redis::purge();
        } catch (\Throwable) {
        }
        $this->app->forgetInstance('redis');
        $this->app->forgetInstance('cache');
        $this->app->forgetInstance('cache.store');
        Cache::clearResolvedInstances();
    }

    private function registerResilientDriverForTest(): void
    {
        $this->resetCacheManagers();
        Cache::extend('resilient_redis', function ($app, array $config) {
            $primary = $app['cache']->store($config['primary'] ?? 'redis');
            $fallback = $app['cache']->store($config['fallback'] ?? 'database');
            $store = new ResilientRedisStore($primary, $fallback, $app->make(RedisCircuitBreaker::class), $config['connection'] ?? 'default', $config['fallback'] ?? 'database');
            $repository = new Repository($store);
            $repository->setEventDispatcher($app['events'] ?? null);

            return $repository;
        });
    }

    public function test_cache_failover_reads_and_writes_when_redis_is_unavailable(): void
    {
        Event::fake([CacheFailedOver::class]);
        $store = Cache::store('failover_test');

        $this->assertTrue($store->put('k1', 'v1', 60));
        $this->assertSame('v1', $store->get('k1'));

        $this->assertTrue($store->add('k2', 'v2', 60));
        $this->assertFalse($store->add('k2', 'changed', 60));
        $this->assertSame('v2', $store->get('k2'));

        $this->assertTrue($store->put('counter', 0, 60));
        $this->assertSame(1, $store->increment('counter'));
        $this->assertSame(3, $store->increment('counter', 2));
        $this->assertSame(2, $store->decrement('counter'));
        $this->assertSame(2, $store->get('counter'));

        $this->assertTrue($store->forever('forever', 'yes'));
        $this->assertSame('yes', $store->get('forever'));

        $this->assertTrue($store->forget('k1'));
        $this->assertNull($store->get('k1'));

        $this->assertSame('default', $store->get('missing', 'default'));

        Event::assertDispatched(CacheFailedOver::class);
    }

    public function test_laravel_failover_lock_falls_back_on_acquire_when_redis_is_unavailable(): void
    {
        // Laravel native failover lock() may return a lazy Redis lock object; acquire() can hit Redis.
        // This documents the framework limitation that motivated ResilientCacheLock;
        // it must only be treated as "known limitation" for Redis connection errors.
        $store = Cache::store('failover_test');
        $lock = $store->lock('test-lock', 10);

        try {
            $acquired = $lock->get();
        } catch (\Throwable $e) {
            $this->assertMatchesRegularExpression(
                '/redis|connection|timed out|refused/i',
                $e::class.' '.$e->getMessage(),
                'Unexpected non-Redis failure from the native failover lock: '.$e::class,
            );
            $this->markTestIncomplete('Laravel native failover lock is lazy and can fail on acquire: '.$e->getMessage());
        }

        $this->assertTrue($acquired);
        $this->assertTrue($lock->release());
    }

    public function test_resilient_cache_store_falls_back_when_redis_is_unavailable(): void
    {
        $this->registerResilientDriverForTest();
        Config::set('cache.stores.resilient_test', [
            'driver' => 'resilient_redis',
            'connection' => 'default',
            'primary' => 'redis_unavailable',
            'fallback' => 'database',
        ]);

        $store = Cache::store('resilient_test');
        $key = 'r1';
        $this->assertTrue($store->put($key, 'v1', 60));
        $this->assertSame('v1', $store->get($key));
        $this->assertSame(1, $store->increment('rcounter'));
        $this->assertSame(2, $store->increment('rcounter'));

        $lock = $store->lock('rlock', 10);
        $this->assertTrue($lock->get());
        $this->assertFalse($store->lock('rlock', 10)->get());
        $this->assertTrue($lock->release());
    }

    public function test_normal_redis_cache_store_works_when_redis_available(): void
    {
        $this->resetCacheManagers();
        Config::set('database.redis.client', 'predis');
        Config::set('database.redis.default', [
            'scheme' => 'tcp',
            'host' => (string) env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD') ?: null,
            'port' => (int) env('REDIS_PORT', 6379),
            'database' => (int) env('REDIS_DB', 0),
            'timeout' => 1.0,
            'read_timeout' => 1.0,
        ]);
        Config::set('database.redis.cache', [
            'scheme' => 'tcp',
            'host' => (string) env('REDIS_HOST', '127.0.0.1'),
            'password' => env('REDIS_PASSWORD') ?: null,
            'port' => (int) env('REDIS_PORT', 6379),
            'database' => (int) env('REDIS_CACHE_DB', 1),
            'timeout' => 1.0,
            'read_timeout' => 1.0,
        ]);
        Config::set('cache.stores.redis', [
            'driver' => 'redis',
            'connection' => 'cache',
            'lock_connection' => 'default',
        ]);

        $store = Cache::store('redis');
        $key = 'cimh:redis:health:'.bin2hex(random_bytes(4));

        $this->assertTrue($store->put($key, 'ok', 30));
        $this->assertSame('ok', $store->get($key));
        $this->assertTrue($store->forget($key));
        $this->assertNull($store->get($key));
    }
}

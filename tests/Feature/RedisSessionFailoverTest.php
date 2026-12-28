<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RedisSessionFailoverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function ($table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        // Broken Redis connection forces session handler fallback.
        Config::set('database.redis.client', 'predis');
        Config::set('database.redis.default', [
            'scheme' => 'tcp',
            'host' => '127.0.0.1',
            'port' => 6399,
            'database' => 0,
            'timeout' => 0.2,
            'read_timeout' => 0.2,
        ]);
        Config::set('database.redis.cache', [
            'scheme' => 'tcp',
            'host' => '127.0.0.1',
            'port' => 6399,
            'database' => 1,
            'timeout' => 0.2,
            'read_timeout' => 0.2,
        ]);
        Config::set('session.driver', 'redis');
        Config::set('session.connection', null);
        Config::set('session.store', null);
        Config::set('cache.default', 'array');

        Route::middleware('web')->get('/api/__redis-session-test', function () {
            $count = (int) session('count', 0) + 1;
            session(['count' => $count]);

            return response()->json([
                'count' => $count,
                'session_id' => session()->getId(),
            ]);
        });
    }

    public function test_web_request_succeeds_and_session_persists_when_redis_is_unavailable(): void
    {
        $first = $this->getJson('/api/__redis-session-test');
        $first->assertOk();
        $first->assertJson(['count' => 1]);
        $sessionId = $first->json('session_id');
        $this->assertNotEmpty($sessionId);

        // Second request should read prior session from DB fallback (same session cookie).
        $second = $this->withCookie(config('session.cookie'), $sessionId)->getJson('/api/__redis-session-test');
        $second->assertOk();
        $second->assertJson(['count' => 2]);

        $this->assertDatabaseHas('sessions', ['id' => $sessionId]);
    }
}

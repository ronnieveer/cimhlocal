<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\TestCase;

/**
 * Verifies the HTTP request pipeline keeps working when Redis is unreachable.
 *
 * Redis is simulated as unavailable by pointing both Redis connections at a
 * closed port. The real Redis instance is never touched, so these tests are
 * deterministic and safe to run anywhere.
 */
class RedisHttpFailoverTest extends TestCase
{
    use RefreshDatabase;

    private const REDIS_PORT_UNAVAILABLE = 6399;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@demo.com',
            'user_name' => 'admin',
            'password' => Hash::make('welcome'),
            'status' => 1,
        ]);

        $this->useUnavailableRedis();
    }

    private function useUnavailableRedis(): void
    {
        Config::set('database.redis.client', 'predis');

        foreach (['default', 'cache'] as $connection) {
            Config::set("database.redis.{$connection}", [
                'scheme' => 'tcp',
                'host' => '127.0.0.1',
                'port' => self::REDIS_PORT_UNAVAILABLE,
                'database' => $connection === 'cache' ? 1 : 0,
                'timeout' => 0.2,
                'read_timeout' => 0.2,
            ]);
        }

        Config::set('database.redis.options.prefix', 'cimh-test-');
        Config::set('cache.prefix', 'cimh-test-cache-');
        Config::set('session.driver', 'redis');
        Config::set('session.connection', null);
        Config::set('session.store', null);

        app()->forgetInstance('redis');
    }

    private function loginAndGetSessionCookie(): Cookie
    {
        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin',
            'password' => 'welcome',
        ]);

        $response->assertOk();

        $sessionCookie = null;
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === config('session.cookie')) {
                $sessionCookie = $cookie;
            }
        }

        $this->assertNotNull($sessionCookie, 'Login response did not set a session cookie.');

        return $sessionCookie;
    }

    public function test_health_endpoint_remains_available(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_login_page_loads_when_redis_is_unavailable(): void
    {
        $this->get('/myapp/login')->assertOk();
    }

    public function test_login_succeeds_when_redis_is_unavailable(): void
    {
        $this->postJson('/api/auth/login', [
            'login' => 'admin',
            'password' => 'welcome',
        ])->assertOk();

        $this->assertAuthenticated();
    }

    public function test_authenticated_request_succeeds_when_redis_is_unavailable(): void
    {
        $sessionCookie = $this->loginAndGetSessionCookie();

        $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.user_name', 'admin');
    }

    public function test_database_session_fallback_persists_session_across_requests(): void
    {
        $sessionCookie = $this->loginAndGetSessionCookie();

        $first = $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->getJson('/api/auth/me');
        $first->assertOk();

        $second = $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->getJson('/api/auth/me');
        $second->assertOk();

        $this->assertSame($first->json('user.id'), $second->json('user.id'));
    }

    public function test_db_backed_write_succeeds_when_redis_is_unavailable(): void
    {
        $sessionCookie = $this->loginAndGetSessionCookie();

        $response = $this->withCookie($sessionCookie->getName(), $sessionCookie->getValue())
            ->putJson('/api/auth/ui-settings', [
                'tableRowDensity' => 'comfortable',
                'formLayout' => 'medium',
            ]);

        $response->assertOk()
            ->assertJsonPath('uiSettings.tableRowDensity', 'comfortable')
            ->assertJsonPath('uiSettings.formLayout', 'medium');
    }
}

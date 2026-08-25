<?php

namespace Tests\Feature;

use Tests\TestCase;

class DatabaseUnavailableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Simulate an unreachable MySQL server by pointing the connection at a
        // non-routable address. The connect fails fast and deterministically
        // (either refused or timed out at the probe timeout) on every
        // platform, without touching the real configuration.
        config()->set('database.connections.mysql.host', '10.255.255.1');
    }

    public function test_web_request_returns_fast_503_without_leaking_internals(): void
    {
        $start = microtime(true);

        $response = $this->get('/myapp/login');

        $this->assertLessThan(
            3.0,
            microtime(true) - $start,
            'A request against an unreachable database must fail fast, not hang.'
        );

        $response->assertServiceUnavailable();
        $response->assertSee('Service Unavailable');
        $response->assertDontSee('SQLSTATE');
        $response->assertDontSee('PDOException');
        $response->assertDontSee('Stack trace');
        $response->assertDontSee('10.255.255.1');
        $response->assertDontSee('cimhdb1');
    }

    public function test_json_request_returns_generic_503(): void
    {
        $start = microtime(true);

        $response = $this->getJson('/api/auth/me');

        $this->assertLessThan(
            3.0,
            microtime(true) - $start,
            'A request against an unreachable database must fail fast, not hang.'
        );

        $response->assertServiceUnavailable();
        $response->assertJson([
            'message' => 'The service is temporarily unavailable. Please try again in a moment.',
        ]);
        $response->assertDontSee('SQLSTATE');
        $response->assertDontSee('PDOException');
        $response->assertDontSee('Stack trace');
        $response->assertDontSee('10.255.255.1');
        $response->assertDontSee('cimhdb1');
    }

    public function test_unauthenticated_api_request_still_returns_generic_503_when_database_is_down(): void
    {
        $response = $this->getJson('/api/unauthorized-endpoint-that-does-not-exist');

        $response->assertServiceUnavailable();
        $response->assertJson([
            'message' => 'The service is temporarily unavailable. Please try again in a moment.',
        ]);
    }
}

<?php

namespace Tests\Unit;

use App\Services\Redis\RedisCircuitBreaker;
use App\Services\Redis\ResilientSessionHandler;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use SessionHandlerInterface;

class ResilientSessionHandlerTest extends TestCase
{
    private string $cbPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->cbPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'redis-cb-session-'.bin2hex(random_bytes(4)).'.json';
        foreach ([$this->cbPath, $this->cbPath.'.lock'] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }

    protected function tearDown(): void
    {
        foreach (array_merge([$this->cbPath, $this->cbPath.'.lock'], glob($this->cbPath.'.tmp.*') ?: []) as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        parent::tearDown();
    }

    public function test_reads_and_writes_fallback_when_primary_redis_handler_fails(): void
    {
        $breaker = new RedisCircuitBreaker($this->cbPath);
        $primary = new class implements SessionHandlerInterface
        {
            public function open(string $path, string $name): bool
            {
                throw new RuntimeException('redis down');
            }

            public function close(): bool
            {
                throw new RuntimeException('redis down');
            }

            public function read(string $id): string|false
            {
                throw new RuntimeException('redis down');
            }

            public function write(string $id, string $data): bool
            {
                throw new RuntimeException('redis down');
            }

            public function destroy(string $id): bool
            {
                throw new RuntimeException('redis down');
            }

            public function gc(int $max_lifetime): int|false
            {
                throw new RuntimeException('redis down');
            }
        };
        $fallback = new ArraySessionHandler;

        $handler = new ResilientSessionHandler($primary, fn () => $fallback, $breaker, 'default', 'database');

        $this->assertTrue($handler->open('', 'laravel-session'));
        $this->assertTrue($handler->write('sess1', 'payload'));
        $this->assertSame('payload', $handler->read('sess1'));
        $this->assertTrue($handler->destroy('sess1'));
        $this->assertSame('', $handler->read('sess1'));
        $this->assertTrue($handler->close());

        $state = $breaker->state('default');
        $this->assertSame(RedisCircuitBreaker::OPEN, $state['state']);
        $this->assertSame('RuntimeException: redis down', $state['last_error']);
    }

    public function test_uses_primary_and_dual_writes_fallback_when_healthy(): void
    {
        $breaker = new RedisCircuitBreaker($this->cbPath);
        $primary = new ArraySessionHandler;
        $fallback = new ArraySessionHandler;
        $handler = new ResilientSessionHandler($primary, fn () => $fallback, $breaker, 'default', 'database');

        $this->assertTrue($handler->write('a', '1'));
        $this->assertSame('1', $handler->read('a'));

        // Dual-write keeps a recovery copy for Redis outage/restart scenarios.
        $this->assertSame('1', $fallback->read('a'));
        $this->assertSame(RedisCircuitBreaker::CLOSED, $breaker->state('default')['state']);
    }
}

class ArraySessionHandler implements SessionHandlerInterface
{
    /** @var array<string,string> */
    private array $data = [];

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        return $this->data[$id] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        $this->data[$id] = $data;

        return true;
    }

    public function destroy(string $id): bool
    {
        unset($this->data[$id]);

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return 0;
    }
}

<?php

namespace Tests\Unit;

use App\Services\Redis\RedisCircuitBreaker;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class RedisCircuitBreakerTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'redis-cb-'.bin2hex(random_bytes(4)).'.json';
        $this->cleanup();
    }

    protected function tearDown(): void
    {
        $this->cleanup();
        parent::tearDown();
    }

    private function cleanup(): void
    {
        foreach (array_merge([$this->path, $this->path.'.lock'], glob($this->path.'.tmp.*') ?: []) as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    public function test_closed_by_default_and_available(): void
    {
        $cb = new RedisCircuitBreaker($this->path);

        $this->assertTrue($cb->isAvailable('default'));
        $this->assertSame(RedisCircuitBreaker::CLOSED, $cb->state('default')['state']);
    }

    public function test_opens_after_failure_threshold(): void
    {
        $cb = new RedisCircuitBreaker($this->path);

        $cb->recordFailure('default', new RuntimeException('redis down 1'));
        $cb->recordFailure('default', new RuntimeException('redis down 2'));
        $this->assertSame(RedisCircuitBreaker::CLOSED, $cb->state('default')['state']);
        $this->assertTrue($cb->isAvailable('default'));

        $cb->recordFailure('default', new RuntimeException('redis down 3'));
        $state = $cb->state('default');
        $this->assertSame(RedisCircuitBreaker::OPEN, $state['state']);
        $this->assertSame(3, $state['failures']);
        $this->assertFalse($cb->isAvailable('default'));
    }

    public function test_open_transitions_to_half_open_after_cooldown_and_probe(): void
    {
        $cb = new RedisCircuitBreaker($this->path);
        $cb->recordFailure('default', new RuntimeException('1'));
        $cb->recordFailure('default', new RuntimeException('2'));
        $cb->recordFailure('default', new RuntimeException('3'));
        $this->assertFalse($cb->isAvailable('default'));

        $all = json_decode((string) file_get_contents($this->path), true);
        $all['default']['open_until'] = time() - 5;
        file_put_contents($this->path, json_encode($all));

        $this->assertTrue($cb->isAvailable('default'));
        $this->assertSame(RedisCircuitBreaker::HALF_OPEN, $cb->state('default')['state']);
    }

    public function test_success_closes_and_resets_failures(): void
    {
        $cb = new RedisCircuitBreaker($this->path);
        $cb->recordFailure('default', new RuntimeException('1'));
        $cb->recordFailure('default', new RuntimeException('2'));
        $cb->recordSuccess('default');

        $state = $cb->state('default');
        $this->assertSame(RedisCircuitBreaker::CLOSED, $state['state']);
        $this->assertSame(0, $state['failures']);
        $this->assertNull($state['last_error']);
        $this->assertNotNull($state['last_success_at']);
        $this->assertTrue($cb->isAvailable('default'));
    }

    public function test_state_is_shared_across_instances_processes(): void
    {
        $cb1 = new RedisCircuitBreaker($this->path);
        $cb2 = new RedisCircuitBreaker($this->path);

        $cb1->recordFailure('default', new RuntimeException('1'));
        $cb1->recordFailure('default', new RuntimeException('2'));
        $cb1->recordFailure('default', new RuntimeException('3'));

        $this->assertSame(RedisCircuitBreaker::OPEN, $cb2->state('default')['state']);
        $this->assertFalse($cb2->isAvailable('default'));

        $cb2->recordSuccess('default');
        $this->assertSame(RedisCircuitBreaker::CLOSED, $cb1->state('default')['state']);
    }

    public function test_should_probe_when_never_probed_or_after_interval(): void
    {
        $cb = new RedisCircuitBreaker($this->path);
        $this->assertTrue($cb->shouldProbe('default', 60));

        $cb->recordProbe('default');
        $this->assertFalse($cb->shouldProbe('default', 60));

        $all = json_decode((string) file_get_contents($this->path), true);
        $all['default']['last_probe_at'] = gmdate(DATE_ATOM, time() - 120);
        file_put_contents($this->path, json_encode($all));
        $this->assertTrue($cb->shouldProbe('default', 60));
    }
}

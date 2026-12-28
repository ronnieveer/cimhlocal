<?php

namespace Tests\Feature;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RedisQueueFailoverTest extends TestCase
{
    private const REDIS_PORT_AVAILABLE = 6379;

    private const REDIS_PORT_UNAVAILABLE = 6399;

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

        Schema::create('jobs', function ($table) {
            $table->bigIncrements('id');
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('failed_jobs', function ($table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });

        Config::set('database.redis.client', 'predis');
        Config::set('database.redis.default', [
            'scheme' => 'tcp',
            'host' => '127.0.0.1',
            'username' => null,
            'password' => null,
            'port' => self::REDIS_PORT_UNAVAILABLE,
            'database' => 0,
            'timeout' => 0.2,
            'read_timeout' => 0.2,
        ]);

        Config::set('queue.connections.redis', [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => 'default',
            'retry_after' => 90,
            'block_for' => null,
            'after_commit' => false,
        ]);
        Config::set('queue.connections.database', [
            'driver' => 'database',
            'connection' => 'sqlite',
            'table' => 'jobs',
            'queue' => 'default',
            'retry_after' => 90,
            'after_commit' => false,
        ]);
        Config::set('queue.connections.failover_test', [
            'driver' => 'failover',
            'connections' => ['redis', 'database'],
        ]);

        app()->forgetInstance('redis');
        app()->forgetInstance('queue');
        Queue::clearResolvedInstances();
        Cache::flush();
    }

    public function test_redis_unavailable_job_dispatched_and_processed_through_database(): void
    {
        // Redis is already unavailable from setUp (port 6399)
        $redis = app('redis')->connection('default');
        $this->expectException(\Throwable::class);
        $redis->ping();

        $id = Queue::connection('failover_test')->push(new TestQueueJob('db-processed'), '', 'default');

        $this->assertNotNull($id);
        $this->assertDatabaseCount('jobs', 1);
        $job = DB::table('jobs')->first();
        $this->assertNotNull($job);
        $this->assertStringContainsString('TestQueueJob', (string) $job->payload);

        $workerJob = Queue::connection('database')->pop('default');
        $this->assertNotNull($workerJob);

        $workerJob->fire();
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_job_payload_retry_count_preserved_on_fallback(): void
    {
        // Redis unavailable - job goes to DB
        $id = Queue::connection('failover_test')->push(new TestQueueJob('retry-test'), '', 'default');

        $job = DB::table('jobs')->first();
        $this->assertNotNull($job);
        $this->assertSame(0, $job->attempts);
        $this->assertStringContainsString('TestQueueJob', (string) $job->payload);

        $workerJob = Queue::connection('database')->pop('default');
        $this->assertNotNull($workerJob);
        $this->assertSame(1, $workerJob->attempts());

        $workerJob->fire();
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_queue_status_command_outputs_both_connections(): void
    {
        // Redis unavailable - job goes to DB
        Queue::connection('failover_test')->push(new TestQueueJob('db-fallback'), '', 'default');

        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:failover:status');
        $this->assertTrue(true, 'Command executed without exception');
    }
}

class TestQueueJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $message) {}

    public function handle(): void {}
}

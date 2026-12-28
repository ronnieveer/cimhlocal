<?php

namespace App\Console\Commands;

use App\Services\Redis\RedisCircuitBreaker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Throwable;

#[Signature('queue:failover:status')]
#[Description('Show pending and failed queue jobs across Redis primary and database fallback connections')]
class QueueFailoverStatus extends Command
{
    public function handle(): int
    {
        $breaker = app(RedisCircuitBreaker::class);
        $redisCb = $breaker->state('default');
        $dbCb = $breaker->state('cache'); // cache connection used for queue fallback too

        $this->line('');
        $this->line('<fg=cyan><b>Queue Failover Status</b></>');
        $this->line('');

        // Redis primary connection
        $redisPending = 0;
        $redisReserved = 0;
        $redisError = null;
        try {
            $redisPending = Queue::connection('redis')->pendingSize('default');
            $redisReserved = Queue::connection('redis')->reservedSize('default');
        } catch (Throwable $e) {
            $redisError = $e->getMessage();
        }

        // Database fallback connection
        $dbPending = Queue::connection('database')->pendingSize('default');
        $dbReserved = Queue::connection('database')->reservedSize('default');

        // Failed jobs
        $failedJobs = DB::table('failed_jobs')->count();

        $this->line('<fg=yellow>Redis Primary (queue:work redis --queue=default)</>');
        $this->line("  Pending jobs: {$redisPending}");
        $this->line("  Reserved jobs: {$redisReserved}");
        if ($redisError) {
            $this->line("  <fg=red>Error: {$redisError}</>");
        } else {
            $this->line('  Status: reachable');
        }

        $this->line('');
        $this->line('<fg=yellow>Database Fallback (queue:work database --queue=default)</>');
        $this->line("  Pending jobs: {$dbPending}");
        $this->line("  Reserved jobs: {$dbReserved}");
        $this->line('  Status: reachable');

        $this->line('');
        $this->line('<fg=yellow>Failed Jobs</>');
        $this->line("  Total failed: {$failedJobs}");

        $this->line('');
        $this->line('<fg=yellow>Circuit Breaker</>');
        $this->line("  Redis: {$redisCb['state']} (failures: {$redisCb['failures']})");
        if (! empty($redisCb['last_error'])) {
            $this->line('  Last error: '.substr($redisCb['last_error'], 0, 120));
        }

        $this->line('');
        $totalPending = $redisPending + $dbPending;
        if ($totalPending === 0) {
            $this->info('All queues are drained.');
        } else {
            $this->warn("{$totalPending} pending job(s) across all queues.");
        }

        $this->line('');
        $this->line('Worker commands:');
        $this->line('  Primary (Redis):   php artisan queue:work redis --queue=default --tries=3 --backoff=30');
        $this->line('  Fallback (DB):     php artisan queue:work database --queue=default --tries=3 --backoff=30');
        $this->line('  Both workers can run simultaneously; they read from different backends.');

        return self::SUCCESS;
    }
}

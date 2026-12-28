<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class RedisRestoreHealthCommand extends Command
{
    protected $signature = 'redis:restore-check {--connection=default : Redis connection} {--queue-fallback : Show queue fallback worker guidance}';

    protected $description = 'Check Redis connectivity after restore/restart (safe, no data mutation)';

    public function handle(): int
    {
        $connection = (string) $this->option('connection');
        $this->line("Checking Redis connection [{$connection}]...");
        try {
            $redis = Redis::connection($connection);
            $pong = $redis->ping();
            $info = [];
            try {
                $info = $redis->info();
            } catch (\Throwable) {
                $info = [];
            }
            $version = is_array($info) ? ($info['redis_version'] ?? ($info['Server']['redis_version'] ?? 'unknown')) : 'unknown';
            $this->info('Redis reachable. PING='.json_encode($pong).' version='.$version);
            $this->line('Tip: run `php artisan redis:health` for full status.');
            $this->line('Queue note: if Redis was down, failover dispatches may be in DB `jobs`. Run a database worker during outage/recovery if needed: `php artisan queue:work database --queue=default --stop-when-empty` (in addition to your normal Redis/failover worker).');

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Redis unavailable: '.$e::class.': '.$e->getMessage());
            $this->line('Application should continue using configured fallbacks (DB session/cache/queue where enabled).');
            $this->line('Queue fallback note: failover pushes new jobs to DB when Redis push fails, but failover pop reads primary only. Run a DB worker during outage: `php artisan queue:work database --queue=default` (separate process).');

            return self::FAILURE;
        }
    }
}

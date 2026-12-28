<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PruneRedisLogsCommand extends Command
{
    protected $signature = 'redis:prune-logs {--days= : Retention days (overrides config)} {--dry-run : Show files that would be deleted}';

    protected $description = 'Prune old Redis log files (date-wise) safely';

    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('redis_resilience.logging.retention_days', 30));
        if ($days < 1) {
            $this->error('Retention days must be >= 1.');

            return self::FAILURE;
        }

        $dir = (string) config('redis_resilience.logging.directory', storage_path('logs/redis'));
        if (! is_dir($dir)) {
            $this->info('No Redis log directory found.');

            return self::SUCCESS;
        }

        $today = Carbon::now()->format('Y-m-d');
        $cutoff = Carbon::now()->subDays($days)->startOfDay();
        $deleted = 0;
        $pattern = $dir.DIRECTORY_SEPARATOR.'redis-*.log';

        foreach (glob($pattern) ?: [] as $file) {
            $base = basename($file);
            if (! preg_match('/^redis-(\d{4}-\d{2}-\d{2})\.log$/', $base, $m)) {
                continue;
            }
            $date = $m[1];
            if ($date === $today) {
                continue; // never delete today's log
            }
            try {
                $fileDate = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
            } catch (\Throwable) {
                continue;
            }
            if ($fileDate->greaterThanOrEqualTo($cutoff)) {
                continue;
            }

            // Avoid deleting files modified very recently (possibly being written).
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime > (time() - 120)) {
                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("Would delete: {$base}");
                $deleted++;

                continue;
            }

            if (@unlink($file)) {
                $deleted++;
                $this->line("Deleted: {$base}");
            }
        }

        $this->info("Redis log prune complete. Files affected: {$deleted}.");

        return self::SUCCESS;
    }
}

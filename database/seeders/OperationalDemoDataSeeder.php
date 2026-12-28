<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Demo operational/transaction data for local/demo environments.
 * Idempotent: delegates to module demo seeders.
 * Does NOT run automatically; call via DemoDataSeeder.
 *
 * Intentionally not seeded (runtime/ephemeral/sensitive/system tables):
 * - sessions, cache, cache_locks, jobs, job_batches, failed_jobs, password_reset_tokens, idempotency_keys
 */
class OperationalDemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            PatientDemoDataSeeder::class,
            InventoryDemoDataSeeder::class,
            FinanceDemoDataSeeder::class,
            AiDemoDataSeeder::class,
            MessengerDemoDataSeeder::class,
            SystemDemoDataSeeder::class,
        ]);
    }
}

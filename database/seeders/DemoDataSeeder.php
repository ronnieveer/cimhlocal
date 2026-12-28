<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Demo data orchestrator for local/demo environments.
 *
 * IMPORTANT: This seeder is intentionally NOT wired into DatabaseSeeder by default.
 * Run manually when you need demo data:
 *   php artisan db:seed --class=DemoDataSeeder
 *
 * It does not truncate tables; it uses idempotent inserts/updates.
 */
class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            MasterDemoDataSeeder::class,
            SalaryDemoDataSeeder::class,
            OperationalDemoDataSeeder::class,
        ]);
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            FormButtonSeeder::class,
            RoleSeeder::class,
            CenterSeeder::class,
            AclSeeder::class,
            ChaitanyaLegacyAccessSeeder::class,
            AdminUserSeeder::class,
            DemoUserSeeder::class,
            AiAssistantSeeder::class,
            ApplicationSettingsSeeder::class,
            ApplicationRulesSeeder::class,
            MessengerSeeder::class,
        ]);

        // Optional demo/reference data for all modules (NOT run by default).
        // Run manually when needed:
        // php artisan db:seed --class=DemoDataSeeder
    }
}

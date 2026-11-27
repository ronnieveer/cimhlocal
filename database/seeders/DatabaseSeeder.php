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
            AdminUserSeeder::class,
            DemoUserSeeder::class,
            AiAssistantSeeder::class,
            ApplicationSettingsSeeder::class,
            ApplicationRulesSeeder::class,
        ]);
    }
}

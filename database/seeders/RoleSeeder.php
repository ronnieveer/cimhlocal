<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Role::updateOrCreate(
            ['userRoleName' => 'Admin'],
            ['ISDefault' => 'Y', 'status' => 1],
        );

        Role::updateOrCreate(
            ['userRoleName' => 'Doctor'],
            ['ISDefault' => 'N', 'status' => 1],
        );
    }
}
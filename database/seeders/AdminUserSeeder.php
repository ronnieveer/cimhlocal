<?php

namespace Database\Seeders;

use App\Models\Center;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCenterAccess;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds the initial administrator for the authentication foundation.
 *
 * The password is taken from env (AUTH_ADMIN_PASSWORD) or falls back to a
 * generated random value which is printed ONCE at seed time. The password is
 * always hashed with Laravel's bcrypt - never stored or logged in plaintext.
 */
class AdminUserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $email = config('app.admin_email', 'admin@demo.com');
        $password = env('AUTH_ADMIN_PASSWORD');

        if ($password === null || $password === '') {
            $password = \Illuminate\Support\Str::password(16);
            $this->command?->warn(sprintf('Generated admin password: %s', $password));
        }

        $adminRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'user_name' => 'admin',
                'email' => $email,
                'password' => Hash::make($password),
                'status' => 1,
                'role_id' => $adminRole->userRoleID,
            ],
        );

        // Demo center access (referenced from chaitanyadb centers)
        $centers = Center::query()->whereIn('centerName', ['Wondercity', 'Warje'])->get();
        foreach ($centers as $center) {
            UserCenterAccess::firstOrCreate(
                ['userID' => $user->id, 'centerID' => $center->centerID],
                ['status' => 1],
            );
        }

        $this->command?->info(sprintf('Admin user ready: %s (role=Admin, status=1)', $email));
    }
}
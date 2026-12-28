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
 * Default credentials are username `admin` with the password from
 * AUTH_ADMIN_PASSWORD (falling back to `user123`). The password is always
 * hashed with Laravel's bcrypt - never stored or logged in plaintext.
 */
class AdminUserSeeder extends Seeder
{
    use WithoutModelEvents;

    private const DEFAULT_PASSWORD = 'user123';

    public function run(): void
    {
        $email = config('app.admin_email', 'admin@demo.com');
        $password = (string) config('app.admin_password');

        if ($password === '') {
            $password = self::DEFAULT_PASSWORD;
        }

        $adminRole = Role::query()->where('userRoleName', 'Admin')->first()
            ?? Role::query()->where('ISDefault', 'Y')->firstOrFail();

        $user = User::query()
            ->where('user_name', 'admin')
            ->orWhere('email', $email)
            ->first();

        if ($user === null) {
            $user = new User([
                'name' => 'Administrator',
                'user_name' => 'admin',
                'email' => $email,
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'status' => 1,
            'role_id' => $adminRole->userRoleID,
        ])->save();

        // Admin receives every active center so the selector and module data
        // are available regardless of center.
        $centers = Center::query()->where('status', 1)->get();
        foreach ($centers as $center) {
            UserCenterAccess::updateOrCreate(
                ['userID' => $user->id, 'centerID' => $center->centerID],
                ['status' => 1],
            );
        }

        if ($user->main_center_id === null && $centers->isNotEmpty()) {
            $user->forceFill(['main_center_id' => $centers->first()->centerID])->save();
        }

        $this->command?->info(sprintf('Admin user ready: %s (username=admin, role=Admin, status=1)', $user->email));
    }
}

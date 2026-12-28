<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            CenterSeeder::class,
        ]);
    }

    public function test_seeds_default_admin_with_all_active_center_access(): void
    {
        config([
            'app.admin_email' => 'admin@cimh.local',
            'app.admin_password' => null,
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::query()->where('user_name', 'admin')->firstOrFail();
        $adminRole = Role::query()->where('userRoleName', 'Admin')->firstOrFail();
        $activeCenterIds = Center::query()->where('status', 1)->orderBy('centerID')->pluck('centerID');

        $this->assertSame('admin@cimh.local', $admin->email);
        $this->assertSame(1, $admin->status);
        $this->assertSame($adminRole->userRoleID, $admin->role_id);
        $this->assertSame($activeCenterIds->first(), $admin->main_center_id);
        $this->assertTrue(Hash::check('user123', $admin->password));

        $this->assertEqualsCanonicalizing(
            $activeCenterIds->all(),
            $admin->centerAccesses()->where('status', 1)->pluck('centerID')->all(),
        );
    }

    public function test_updates_existing_admin_without_creating_duplicate(): void
    {
        config([
            'app.admin_email' => 'admin@cimh.local',
            'app.admin_password' => 'user123',
        ]);

        $existing = User::factory()->create([
            'name' => 'Legacy Administrator',
            'email' => 'admin@cimh.local',
            'user_name' => 'admin',
            'password' => Hash::make('old-password'),
            'status' => 0,
            'role_id' => null,
        ]);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::query()->where('user_name', 'admin')->count());

        $existing->refresh();

        $this->assertSame('Legacy Administrator', $existing->name);
        $this->assertSame(1, $existing->status);
        $this->assertTrue(Hash::check('user123', $existing->password));
    }

    public function test_default_admin_can_log_in_with_username_and_password(): void
    {
        config([
            'app.admin_email' => 'admin@cimh.local',
            'app.admin_password' => 'user123',
        ]);

        $this->seed(AdminUserSeeder::class);

        $this->postJson('/api/auth/login', [
            'login' => 'admin',
            'password' => 'user123',
        ])->assertOk()
            ->assertJsonPath('user.user_name', 'admin')
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.password_hash');

        $this->assertAuthenticated();
    }
}

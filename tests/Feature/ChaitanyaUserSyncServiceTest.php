<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\ChaitanyaUserSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChaitanyaUserSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_password_on_matching_legacy_user_id(): void
    {
        $user = User::factory()->create([
            'name' => 'Existing Name',
            'email' => 'existing@cimh.local',
            'user_name' => 'existing',
            'password' => Hash::make('old-password'),
        ]);

        $result = app(ChaitanyaUserSyncService::class)->sync([
            [
                'user_id' => $user->id,
                'user_name' => 'Legacy Name',
                'password' => 'legacy-password',
                'userRoleID' => null,
                'status' => 0,
            ],
        ]);

        $this->assertSame(['created' => 0, 'updated' => 1, 'skipped' => 0], $result);

        $user->refresh();

        $this->assertTrue(Hash::check('legacy-password', $user->password));
        $this->assertSame('existing@cimh.local', $user->email);
        $this->assertSame('existing', $user->user_name);
    }

    public function test_creates_missing_user_with_legacy_id_and_hashed_password(): void
    {
        $role = Role::query()->create([
            'userRoleName' => 'Sync Role',
            'ISDefault' => 'N',
            'status' => 1,
        ]);

        $result = app(ChaitanyaUserSyncService::class)->sync([
            [
                'user_id' => 4242,
                'user_name' => 'GAYATRI',
                'password' => 'legacy-secret',
                'userRoleID' => $role->userRoleID,
                'status' => 1,
            ],
        ]);

        $this->assertSame(['created' => 1, 'updated' => 0, 'skipped' => 0], $result);

        $createdUser = User::query()->findOrFail(4242);

        $this->assertModelExists($createdUser);
        $this->assertDatabaseHas('users', [
            'id' => 4242,
            'user_name' => 'GAYATRI',
            'email' => 'gayatri@cimh.local',
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
        $this->assertTrue(Hash::check('legacy-secret', $createdUser->password));
    }

    public function test_skips_legacy_user_id_zero(): void
    {
        $result = app(ChaitanyaUserSyncService::class)->sync([
            [
                'user_id' => 0,
                'user_name' => 'admin',
                'password' => 'admin0%',
                'userRoleID' => 1,
                'status' => 0,
            ],
        ]);

        $this->assertSame(['created' => 0, 'updated' => 0, 'skipped' => 1], $result);
        $this->assertDatabaseMissing('users', ['id' => 0]);
        $this->assertSame(0, User::query()->where('id', '<=', 0)->count());
    }
}

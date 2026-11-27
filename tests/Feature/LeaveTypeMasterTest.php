<?php

namespace Tests\Feature;

use App\Models\LeaveTypeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeaveTypeMasterTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Super Admin',
            'ISDefault' => 'Y',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'leavetypeadmin@demo.com',
            'user_name' => 'leavetypeadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'leavetyperestricted@demo.com',
            'user_name' => 'restricted',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => null,
        ]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    public function test_leave_types_require_authentication(): void
    {
        $this->getJson('/api/leavetypes')->assertStatus(401);
        $this->postJson('/api/leavetypes', ['leaveTypeName' => 'Casual Leave'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $leavetype = LeaveTypeMaster::create(['leaveTypeName' => 'Casual Leave']);

        $this->assertSame($admin->id, (int) $leavetype->createdUser);
        $this->assertSame($admin->id, (int) $leavetype->modifiedUser);
        $this->assertNotNull($leavetype->createdDateTime);
        $this->assertNotNull($leavetype->modifiedDateTime);

        $leavetype->update(['leaveTypeName' => 'Sick Leave']);

        $this->assertSame($admin->id, (int) $leavetype->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $leavetype->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/leavetypes', ['leaveTypeName' => 'Casual Leave'])
            ->assertStatus(201)
            ->assertJsonPath('leavetype.createdUser', $admin->id)
            ->assertJsonPath('leavetype.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/leavetypes')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/leavetypes', ['leaveTypeName' => 'Casual Leave', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('leavetype.leaveTypeName', 'Casual Leave')
            ->assertJsonPath('leavetype.status', 1)
            ->assertJsonPath('leavetype.createdUser', $admin->id)
            ->assertJsonPath('leavetype.modifiedUser', $admin->id)
            ->json('leavetype');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/leavetypes')->assertOk()->json('data'))
            ->firstWhere('leaveTypeID', $create['leaveTypeID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('leavetype_master', [
            'leaveTypeID' => $create['leaveTypeID'],
            'leaveTypeName' => 'Casual Leave',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/leavetypes', ['leaveTypeName' => 'Casual Leave'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('leaveTypeName', $dupe['errors']);

        $invalid = $this->postJson('/api/leavetypes', ['leaveTypeName' => 'Casual Leave 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('leaveTypeName', $invalid['errors']);

        $this->getJson('/api/leavetypes/'.$create['leaveTypeID'])->assertOk();

        $update = $this->putJson('/api/leavetypes/'.$create['leaveTypeID'], [
            'leaveTypeName' => 'Sick Leave',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('leavetype.leaveTypeName', 'Sick Leave')
            ->assertJsonPath('leavetype.version', 2)
            ->json('leavetype');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/leavetypes/'.$create['leaveTypeID'], [
            'leaveTypeName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('leavetype.leaveTypeName', 'Sick Leave');

        $this->assertNotNull($stale['leavetype']);

        $this->deleteJson('/api/leavetypes/'.$create['leaveTypeID'])->assertOk();

        $this->assertDatabaseHas('leavetype_master', [
            'leaveTypeID' => $create['leaveTypeID'],
            'status' => LeaveTypeMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'LEAVETYPE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['leaveTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'LEAVETYPE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['leaveTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'LEAVETYPE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['leaveTypeID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/leavetypes')->assertStatus(403);
        $this->postJson('/api/leavetypes', ['leaveTypeName' => 'Casual Leave'])->assertStatus(403);
    }
}

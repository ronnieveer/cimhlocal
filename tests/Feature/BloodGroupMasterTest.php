<?php

namespace Tests\Feature;

use App\Models\BloodGroupMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BloodGroupMasterTest extends TestCase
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
            'email' => 'bloodgroupadmin@demo.com',
            'user_name' => 'bloodgroupadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'bloodgrouprestricted@demo.com',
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

    public function test_bloodgroups_require_authentication(): void
    {
        $this->getJson('/api/bloodgroups')->assertStatus(401);
        $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'A+'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $bloodGroup = BloodGroupMaster::create(['bloodGroupName' => 'A+']);

        $this->assertSame($admin->id, (int) $bloodGroup->createdUser);
        $this->assertSame($admin->id, (int) $bloodGroup->modifiedUser);
        $this->assertNotNull($bloodGroup->createdDateTime);
        $this->assertNotNull($bloodGroup->modifiedDateTime);

        $bloodGroup->update(['bloodGroupName' => 'AB-']);

        $this->assertSame($admin->id, (int) $bloodGroup->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $bloodGroup->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'A+'])
            ->assertStatus(201)
            ->assertJsonPath('bloodGroup.createdUser', $admin->id)
            ->assertJsonPath('bloodGroup.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/bloodgroups')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'A+', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('bloodGroup.bloodGroupName', 'A+')
            ->assertJsonPath('bloodGroup.status', 1)
            ->assertJsonPath('bloodGroup.createdUser', $admin->id)
            ->assertJsonPath('bloodGroup.modifiedUser', $admin->id)
            ->json('bloodGroup');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/bloodgroups')->assertOk()->json('data'))
            ->firstWhere('bloodGroupID', $create['bloodGroupID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('bloodgroup_master', [
            'bloodGroupID' => $create['bloodGroupID'],
            'bloodGroupName' => 'A+',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'A+'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('bloodGroupName', $dupe['errors']);

        $invalid = $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'test123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('bloodGroupName', $invalid['errors']);

        $this->getJson('/api/bloodgroups/'.$create['bloodGroupID'])->assertOk();

        $update = $this->putJson('/api/bloodgroups/'.$create['bloodGroupID'], [
            'bloodGroupName' => 'AB-',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('bloodGroup.bloodGroupName', 'AB-')
            ->assertJsonPath('bloodGroup.version', 2)
            ->json('bloodGroup');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/bloodgroups/'.$create['bloodGroupID'], [
            'bloodGroupName' => 'B-',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('bloodGroup.bloodGroupName', 'AB-');

        $this->assertNotNull($stale['bloodGroup']);

        $this->deleteJson('/api/bloodgroups/'.$create['bloodGroupID'])->assertOk();

        $this->assertDatabaseHas('bloodgroup_master', [
            'bloodGroupID' => $create['bloodGroupID'],
            'status' => BloodGroupMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'BLOODGROUP_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['bloodGroupID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'BLOODGROUP_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['bloodGroupID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'BLOODGROUP_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['bloodGroupID'],
        ]);
    }

    public function test_blood_group_name_is_limited_to_five_characters(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'A+B+C+'])
            ->assertStatus(422);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/bloodgroups')->assertStatus(403);
        $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'A+'])->assertStatus(403);
    }
}

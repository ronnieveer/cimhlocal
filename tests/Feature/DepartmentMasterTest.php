<?php

namespace Tests\Feature;

use App\Models\DepartmentMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DepartmentMasterTest extends TestCase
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
            'email' => 'deptadmin@demo.com',
            'user_name' => 'deptadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'deptrestricted@demo.com',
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

    public function test_departments_require_authentication(): void
    {
        $this->getJson('/api/departments')->assertStatus(401);
        $this->postJson('/api/departments', ['departmentName' => 'Cardiology'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        // No login - direct model usage (tinker/importer/seed) path.
        $department = DepartmentMaster::create(['departmentName' => 'Dermatology']);

        $this->assertSame($admin->id, (int) $department->createdUser);
        $this->assertSame($admin->id, (int) $department->modifiedUser);
        $this->assertNotNull($department->createdDateTime);
        $this->assertNotNull($department->modifiedDateTime);

        // created fields survive a later edit untouched.
        $department->update(['departmentName' => 'Dermatology Wing']);

        $this->assertSame($admin->id, (int) $department->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $department->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'deptadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->postJson('/api/departments', ['departmentName' => 'Cardiology'])
            ->assertStatus(201)
            ->assertJsonPath('department.createdUser', $admin->id)
            ->assertJsonPath('department.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'deptadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $list = $this->getJson('/api/departments')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/departments', ['departmentName' => 'Radiology', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('department.departmentName', 'Radiology')
            ->assertJsonPath('department.status', 1)
            ->assertJsonPath('department.createdUser', $admin->id)
            ->assertJsonPath('department.modifiedUser', $admin->id)
            ->json('department');

        $this->assertSame(1, $create['version']);

        // The list response carries the resolved user name the frontend shows.
        $listRow = collect($this->getJson('/api/departments')->assertOk()->json('data'))
            ->firstWhere('departmentID', $create['departmentID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('department_master', [
            'departmentID' => $create['departmentID'],
            'departmentName' => 'Radiology',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/departments', ['departmentName' => 'Radiology'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('departmentName', $dupe['errors']);

        $invalid = $this->postJson('/api/departments', ['departmentName' => 'Radiology 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('departmentName', $invalid['errors']);

        $this->getJson('/api/departments/'.$create['departmentID'])->assertOk();

        $update = $this->putJson('/api/departments/'.$create['departmentID'], [
            'departmentName' => 'Radiology Dept',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('department.departmentName', 'Radiology Dept')
            ->assertJsonPath('department.version', 2)
            ->json('department');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/departments/'.$create['departmentID'], [
            'departmentName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('department.departmentName', 'Radiology Dept');

        $this->assertNotNull($stale['department']);

        $this->deleteJson('/api/departments/'.$create['departmentID'])->assertOk();

        $this->assertDatabaseHas('department_master', [
            'departmentID' => $create['departmentID'],
            'status' => DepartmentMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DEPARTMENT_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['departmentID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DEPARTMENT_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['departmentID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DEPARTMENT_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['departmentID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $this->restrictedUser();
        $this->postJson('/api/auth/login', [
            'login' => 'deptrestricted@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->getJson('/api/departments')->assertStatus(403);
        $this->postJson('/api/departments', ['departmentName' => 'Cardiology'])->assertStatus(403);
    }
}

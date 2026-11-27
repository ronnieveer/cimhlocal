<?php

namespace Tests\Feature;

use App\Models\DepartmentMaster;
use App\Models\DesignationMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DesignationMasterTest extends TestCase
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
            'email' => 'desigadmin@demo.com',
            'user_name' => 'desigadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'desigrestricted@demo.com',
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

    private function createDepartment(): DepartmentMaster
    {
        $dept = DepartmentMaster::create(['departmentName' => 'Cardiology']);

        return $dept;
    }

    public function test_designations_require_authentication(): void
    {
        $this->getJson('/api/designations')->assertStatus(401);
        $this->postJson('/api/designations', ['designationName' => 'Cardiologist', 'departmentID' => 1])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();
        $dept = $this->createDepartment();

        $designation = DesignationMaster::create(['designationName' => 'Cardiologist', 'departmentID' => $dept->departmentID]);

        $this->assertSame($admin->id, (int) $designation->createdUser);
        $this->assertSame($admin->id, (int) $designation->modifiedUser);
        $this->assertNotNull($designation->createdDateTime);
        $this->assertNotNull($designation->modifiedDateTime);

        $designation->update(['designationName' => 'Cardiologist Senior']);

        $this->assertSame($admin->id, (int) $designation->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $designation->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $dept = $this->createDepartment();

        $this->postJson('/api/designations', ['designationName' => 'Cardiologist', 'departmentID' => $dept->departmentID])
            ->assertStatus(201)
            ->assertJsonPath('designation.createdUser', $admin->id)
            ->assertJsonPath('designation.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $dept = $this->createDepartment();

        $list = $this->getJson('/api/designations')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/designations', ['designationName' => 'Cardiologist', 'departmentID' => $dept->departmentID, 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('designation.designationName', 'Cardiologist')
            ->assertJsonPath('designation.departmentID', $dept->departmentID)
            ->assertJsonPath('designation.status', 1)
            ->assertJsonPath('designation.createdUser', $admin->id)
            ->assertJsonPath('designation.modifiedUser', $admin->id)
            ->json('designation');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/designations')->assertOk()->json('data'))
            ->firstWhere('designationID', $create['designationID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);
        $this->assertSame('Cardiology', $listRow['department']['departmentName'] ?? null);

        $this->assertDatabaseHas('designation_master', [
            'designationID' => $create['designationID'],
            'designationName' => 'Cardiologist',
            'departmentID' => $dept->departmentID,
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/designations', ['designationName' => 'Cardiologist', 'departmentID' => $dept->departmentID])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('designationName', $dupe['errors']);

        $invalid = $this->postJson('/api/designations', ['designationName' => 'Cardiologist 123', 'departmentID' => $dept->departmentID])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('designationName', $invalid['errors']);

        $this->getJson('/api/designations/'.$create['designationID'])->assertOk();

        $update = $this->putJson('/api/designations/'.$create['designationID'], [
            'designationName' => 'Senior Cardiologist',
            'departmentID' => $dept->departmentID,
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('designation.designationName', 'Senior Cardiologist')
            ->assertJsonPath('designation.version', 2)
            ->json('designation');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/designations/'.$create['designationID'], [
            'designationName' => 'Should Not Save',
            'departmentID' => $dept->departmentID,
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('designation.designationName', 'Senior Cardiologist');

        $this->assertNotNull($stale['designation']);

        $this->deleteJson('/api/designations/'.$create['designationID'])->assertOk();

        $this->assertDatabaseHas('designation_master', [
            'designationID' => $create['designationID'],
            'status' => DesignationMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DESIGNATION_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['designationID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DESIGNATION_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['designationID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DESIGNATION_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['designationID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/designations')->assertStatus(403);
        $this->postJson('/api/designations', ['designationName' => 'Cardiologist', 'departmentID' => 1])->assertStatus(403);
    }

    public function test_add_cl_flag_defaults_to_zero_and_is_maintained(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $dept = $this->createDepartment();

        $created = $this->postJson('/api/designations', ['designationName' => 'Cardiologist', 'departmentID' => $dept->departmentID])
            ->assertStatus(201)
            ->assertJsonPath('designation.addCLflag', 0)
            ->json('designation');

        $this->postJson('/api/designations', [
            'designationName' => 'Cardiologist 123',
            'departmentID' => $dept->departmentID,
            'addCLflag' => 2,
        ])->assertStatus(422)->assertJsonValidationErrors('addCLflag');

        $updated = $this->putJson('/api/designations/'.$created['designationID'], [
            'designationName' => $created['designationName'],
            'departmentID' => $dept->departmentID,
            'addCLflag' => 1,
            'status' => 1,
            'version' => $created['version'],
        ])->assertOk()
            ->assertJsonPath('designation.addCLflag', 1)
            ->json('designation');

        $this->assertSame(2, $updated['version']);

        $listRow = collect($this->getJson('/api/designations')->assertOk()->json('data'))
            ->firstWhere('designationID', $created['designationID']);

        $this->assertSame(1, $listRow['addCLflag']);

        $this->assertDatabaseHas('designation_master', [
            'designationID' => $created['designationID'],
            'addCLflag' => 1,
        ]);
    }
}

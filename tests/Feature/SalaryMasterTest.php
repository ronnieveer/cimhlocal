<?php

namespace Tests\Feature;

use App\Models\GradeMaster;
use App\Models\Role;
use App\Models\SalaryMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SalaryMasterTest extends TestCase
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
            'email' => 'salaryadmin@demo.com',
            'user_name' => 'salaryadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'salaryrestricted@demo.com',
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

    private function grade(): GradeMaster
    {
        return GradeMaster::create([
            'gradeName' => 'Grade A',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    public function test_salary_require_authentication(): void
    {
        $this->getJson('/api/salaries')->assertStatus(401);
        $this->postJson('/api/salaries', ['gradeID' => 1, 'basicSalAmt' => 6000])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();
        $grade = $this->grade();

        $salary = SalaryMaster::create([
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 6000,
            'DA' => 2000,
            'CONV' => 0,
            'PF' => 0,
            'PT' => 0,
            'totalSalAmt' => 8000,
        ]);

        $this->assertSame($admin->id, (int) $salary->createdUser);
        $this->assertSame($admin->id, (int) $salary->modifiedUser);
        $this->assertNotNull($salary->createdDateTime);
        $this->assertNotNull($salary->modifiedDateTime);

        $salary->update(['basicSalAmt' => 7000]);

        $this->assertSame($admin->id, (int) $salary->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $salary->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $grade = $this->grade();
        $this->login($admin);

        $this->postJson('/api/salaries', ['gradeID' => $grade->gradeID, 'basicSalAmt' => 6000, 'DA' => 2000, 'CONV' => 500])
            ->assertStatus(201)
            ->assertJsonPath('salary.createdUser', $admin->id)
            ->assertJsonPath('salary.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $grade = $this->grade();
        $this->login($admin);

        $list = $this->getJson('/api/salaries')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/salaries', [
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 6000,
            'DA' => 2000,
            'CONV' => 500,
            'PF' => 1,
            'PT' => 1,
            'status' => 1,
        ])
            ->assertStatus(201)
            ->assertJsonPath('salary.gradeID', $grade->gradeID)
            ->assertJsonPath('salary.basicSalAmt', '6000.00')
            ->assertJsonPath('salary.totalSalAmt', '8500.00')
            ->assertJsonPath('salary.createdUser', $admin->id)
            ->assertJsonPath('salary.modifiedUser', $admin->id)
            ->json('salary');

        $this->assertSame(1, $create['version']);

        $this->assertDatabaseHas('salary_master', [
            'salaryMasterID' => $create['salaryMasterID'],
            'gradeID' => $grade->gradeID,
            'totalSalAmt' => '8500.00',
            'status' => 1,
            'version' => 1,
        ]);

        $missingGrade = $this->postJson('/api/salaries', ['gradeID' => '', 'basicSalAmt' => 6000])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('gradeID', $missingGrade['errors']);

        $badGrade = $this->postJson('/api/salaries', ['gradeID' => 99999, 'basicSalAmt' => 6000])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('gradeID', $badGrade['errors']);

        $this->getJson('/api/salaries/'.$create['salaryMasterID'])->assertOk();

        $update = $this->putJson('/api/salaries/'.$create['salaryMasterID'], [
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 8600,
            'DA' => 2400,
            'CONV' => 0,
            'PF' => 0,
            'PT' => 0,
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('salary.basicSalAmt', '8600.00')
            ->assertJsonPath('salary.totalSalAmt', '11000.00')
            ->assertJsonPath('salary.version', 2)
            ->json('salary');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/salaries/'.$create['salaryMasterID'], [
            'gradeID' => $grade->gradeID,
            'basicSalAmt' => 9999,
            'DA' => 0,
            'CONV' => 0,
            'PF' => 0,
            'PT' => 0,
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('salary.basicSalAmt', '8600.00');

        $this->assertNotNull($stale['salary']);

        $this->deleteJson('/api/salaries/'.$create['salaryMasterID'])->assertOk();

        $this->assertDatabaseHas('salary_master', [
            'salaryMasterID' => $create['salaryMasterID'],
            'status' => SalaryMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'SALARY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['salaryMasterID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'SALARY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['salaryMasterID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'SALARY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['salaryMasterID'],
        ]);
    }

    public function test_dependencies_returns_active_grades(): void
    {
        $admin = $this->adminUser();
        $grade = $this->grade();
        GradeMaster::create([
            'gradeName' => 'Grade Hidden',
            'status' => 0,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
        $this->login($admin);

        $response = $this->getJson('/api/salaries/dependencies')->assertOk()->json();

        $this->assertNotEmpty($response['grades']);
        $this->assertTrue(collect($response['grades'])->contains('gradeID', $grade->gradeID));
        $this->assertFalse(collect($response['grades'])->contains('gradeName', 'Grade Hidden'));
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/salaries')->assertStatus(403);
        $this->postJson('/api/salaries', ['gradeID' => 1, 'basicSalAmt' => 6000])->assertStatus(403);
        $this->getJson('/api/salaries/dependencies')->assertStatus(403);
    }
}

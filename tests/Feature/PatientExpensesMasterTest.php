<?php

namespace Tests\Feature;

use App\Models\PatientExpensesMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PatientExpensesMasterTest extends TestCase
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
            'email' => 'patientexpensesadmin@demo.com',
            'user_name' => 'patientexpensesadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'patientexpensesrestricted@demo.com',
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

    public function test_patient_expenses_require_authentication(): void
    {
        $this->getJson('/api/patientexpenses')->assertStatus(401);
        $this->postJson('/api/patientexpenses', ['expensesName' => 'Psychiatric Treatment'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $patientexpense = PatientExpensesMaster::create(['expensesName' => 'Psychiatric Treatment']);

        $this->assertSame($admin->id, (int) $patientexpense->createdUser);
        $this->assertSame($admin->id, (int) $patientexpense->modifiedUser);
        $this->assertNotNull($patientexpense->createdDateTime);
        $this->assertNotNull($patientexpense->modifiedDateTime);

        $patientexpense->update(['expensesName' => 'PERSONAL EXPENSE']);

        $this->assertSame($admin->id, (int) $patientexpense->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $patientexpense->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/patientexpenses', ['expensesName' => 'Psychiatric Treatment'])
            ->assertStatus(201)
            ->assertJsonPath('patientexpense.createdUser', $admin->id)
            ->assertJsonPath('patientexpense.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/patientexpenses')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/patientexpenses', ['expensesName' => 'Psychiatric Treatment', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('patientexpense.expensesName', 'Psychiatric Treatment')
            ->assertJsonPath('patientexpense.status', 1)
            ->assertJsonPath('patientexpense.createdUser', $admin->id)
            ->assertJsonPath('patientexpense.modifiedUser', $admin->id)
            ->json('patientexpense');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/patientexpenses')->assertOk()->json('data'))
            ->firstWhere('patientExpensesID', $create['patientExpensesID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('patient_expenses_master', [
            'patientExpensesID' => $create['patientExpensesID'],
            'expensesName' => 'Psychiatric Treatment',
            'status' => 1,
            'version' => 1,
        ]);

        $missingName = $this->postJson('/api/patientexpenses', ['expensesName' => ''])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('expensesName', $missingName['errors']);

        $this->getJson('/api/patientexpenses/'.$create['patientExpensesID'])->assertOk();

        $update = $this->putJson('/api/patientexpenses/'.$create['patientExpensesID'], [
            'expensesName' => 'PERSONAL EXPENSE',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('patientexpense.expensesName', 'PERSONAL EXPENSE')
            ->assertJsonPath('patientexpense.version', 2)
            ->json('patientexpense');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/patientexpenses/'.$create['patientExpensesID'], [
            'expensesName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('patientexpense.expensesName', 'PERSONAL EXPENSE');

        $this->assertNotNull($stale['patientexpense']);

        $this->deleteJson('/api/patientexpenses/'.$create['patientExpensesID'])->assertOk();

        $this->assertDatabaseHas('patient_expenses_master', [
            'patientExpensesID' => $create['patientExpensesID'],
            'status' => PatientExpensesMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'PATIENT_EXPENSES_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['patientExpensesID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'PATIENT_EXPENSES_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['patientExpensesID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'PATIENT_EXPENSES_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['patientExpensesID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/patientexpenses')->assertStatus(403);
        $this->postJson('/api/patientexpenses', ['expensesName' => 'Psychiatric Treatment'])->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\MedicineTypeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MedicineTypeMasterTest extends TestCase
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
            'email' => 'medicinetypeadmin@demo.com',
            'user_name' => 'medicinetypeadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'medicinetyperestricted@demo.com',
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

    public function test_medicine_types_require_authentication(): void
    {
        $this->getJson('/api/medicinetypes')->assertStatus(401);
        $this->postJson('/api/medicinetypes', ['medicineTypeName' => 'Tablets'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $medicinetype = MedicineTypeMaster::create(['medicineTypeName' => 'Tablets']);

        $this->assertSame($admin->id, (int) $medicinetype->createdUser);
        $this->assertSame($admin->id, (int) $medicinetype->modifiedUser);
        $this->assertNotNull($medicinetype->createdDateTime);
        $this->assertNotNull($medicinetype->modifiedDateTime);

        $medicinetype->update(['medicineTypeName' => 'Syrups']);

        $this->assertSame($admin->id, (int) $medicinetype->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $medicinetype->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/medicinetypes', ['medicineTypeName' => 'Tablets'])
            ->assertStatus(201)
            ->assertJsonPath('medicinetype.createdUser', $admin->id)
            ->assertJsonPath('medicinetype.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/medicinetypes')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/medicinetypes', ['medicineTypeName' => 'Tablets', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('medicinetype.medicineTypeName', 'Tablets')
            ->assertJsonPath('medicinetype.status', 1)
            ->assertJsonPath('medicinetype.createdUser', $admin->id)
            ->assertJsonPath('medicinetype.modifiedUser', $admin->id)
            ->json('medicinetype');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/medicinetypes')->assertOk()->json('data'))
            ->firstWhere('medicineTypeID', $create['medicineTypeID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('medicinetype_master', [
            'medicineTypeID' => $create['medicineTypeID'],
            'medicineTypeName' => 'Tablets',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/medicinetypes', ['medicineTypeName' => 'Tablets'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineTypeName', $dupe['errors']);

        $invalid = $this->postJson('/api/medicinetypes', ['medicineTypeName' => 'Tablets 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineTypeName', $invalid['errors']);

        $this->getJson('/api/medicinetypes/'.$create['medicineTypeID'])->assertOk();

        $update = $this->putJson('/api/medicinetypes/'.$create['medicineTypeID'], [
            'medicineTypeName' => 'Syrups',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('medicinetype.medicineTypeName', 'Syrups')
            ->assertJsonPath('medicinetype.version', 2)
            ->json('medicinetype');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/medicinetypes/'.$create['medicineTypeID'], [
            'medicineTypeName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('medicinetype.medicineTypeName', 'Syrups');

        $this->assertNotNull($stale['medicinetype']);

        $this->deleteJson('/api/medicinetypes/'.$create['medicineTypeID'])->assertOk();

        $this->assertDatabaseHas('medicinetype_master', [
            'medicineTypeID' => $create['medicineTypeID'],
            'status' => MedicineTypeMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINETYPE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['medicineTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINETYPE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['medicineTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINETYPE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['medicineTypeID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/medicinetypes')->assertStatus(403);
        $this->postJson('/api/medicinetypes', ['medicineTypeName' => 'Tablets'])->assertStatus(403);
    }
}

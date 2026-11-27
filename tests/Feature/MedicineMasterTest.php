<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormButton;
use App\Models\FormButtonAllocation;
use App\Models\MedicineCategoryMaster;
use App\Models\MedicineMaster;
use App\Models\MedicineTypeMaster;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MedicineMasterTest extends TestCase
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
            'email' => 'medicineadmin@demo.com',
            'user_name' => 'medicineadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'medicinerestricted@demo.com',
            'user_name' => 'restricted',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => null,
        ]);
    }

    private function category(): MedicineCategoryMaster
    {
        return MedicineCategoryMaster::create(['medicineCategoryName' => 'General']);
    }

    private function type(string $name = 'TAB'): MedicineTypeMaster
    {
        return MedicineTypeMaster::create(['medicineTypeName' => $name]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    public function test_medicines_require_authentication(): void
    {
        $this->getJson('/api/medicines')->assertStatus(401);
        $this->postJson('/api/medicines', ['medicineName' => 'ACILOC RD'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();
        $category = $this->category();
        $type = $this->type();

        $medicine = MedicineMaster::create([
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => 'ACILOC RD',
        ]);

        $this->assertSame($admin->id, (int) $medicine->createdUser);
        $this->assertSame($admin->id, (int) $medicine->modifiedUser);
        $this->assertNotNull($medicine->createdDateTime);
        $this->assertNotNull($medicine->modifiedDateTime);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $category = $this->category();
        $type = $this->type();

        $this->postJson('/api/auth/login', [
            'login' => 'medicineadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->postJson('/api/medicines', [
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => 'ACILOC RD',
        ])->assertStatus(201)
            ->assertJsonPath('medicine.createdUser', $admin->id)
            ->assertJsonPath('medicine.modifiedUser', $admin->id)
            ->assertJsonPath('medicine.medicineCategoryID', $category->medicineCategoryID)
            ->assertJsonPath('medicine.medicineTypeID', $type->medicineTypeID);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);
        $category = $this->category();
        $otherCategory = MedicineCategoryMaster::create(['medicineCategoryName' => 'Psychiatric']);
        $type = $this->type('TAB');

        $list = $this->getJson('/api/medicines')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/medicines', [
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => 'ACILOC RD',
            'medicineVolume' => '500 ml',
            'medicinePackage' => '10.00',
            'medicineQty' => 2,
            'medicineRate' => 15.5,
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('medicine.medicineName', 'ACILOC RD')
            ->assertJsonPath('medicine.medicineCategoryID', $category->medicineCategoryID)
            ->assertJsonPath('medicine.medicineTypeID', $type->medicineTypeID)
            ->assertJsonPath('medicine.medicineQty', 2)
            ->assertJsonPath('medicine.medicineRate', '15.50')
            ->assertJsonPath('medicine.status', 1)
            ->assertJsonPath('medicine.createdUser', $admin->id)
            ->assertJsonPath('medicine.modifiedUser', $admin->id)
            ->json('medicine');

        $this->assertSame(1, $create['version']);

        // The list response carries the resolved category/type and user name.
        $listRow = collect($this->getJson('/api/medicines')->assertOk()->json('data'))
            ->firstWhere('medicineMasterID', $create['medicineMasterID']);
        $this->assertSame('General', $listRow['medicine_category']['medicineCategoryName'] ?? null);
        $this->assertSame('TAB', $listRow['medicine_type']['medicineTypeName'] ?? null);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('medicine_master', [
            'medicineMasterID' => $create['medicineMasterID'],
            'medicineName' => 'ACILOC RD',
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'status' => 1,
            'version' => 1,
        ]);

        $missingName = $this->postJson('/api/medicines', [
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => '',
        ])->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineName', $missingName['errors']);

        $badCategory = $this->postJson('/api/medicines', [
            'medicineCategoryID' => 99999,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => 'ACILOC RD',
        ])->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineCategoryID', $badCategory['errors']);

        $missingType = $this->postJson('/api/medicines', [
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineName' => 'ACILOC RD',
        ])->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineTypeID', $missingType['errors']);

        $badRate = $this->postJson('/api/medicines', [
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => 'ACILOC RD',
            'medicineRate' => -5,
        ])->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineRate', $badRate['errors']);

        $this->getJson('/api/medicines/'.$create['medicineMasterID'])->assertOk();

        $update = $this->putJson('/api/medicines/'.$create['medicineMasterID'], [
            'medicineCategoryID' => $otherCategory->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => 'ACILOC RD',
            'medicineQty' => 3,
            'medicineRate' => 16,
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('medicine.medicineCategoryID', $otherCategory->medicineCategoryID)
            ->assertJsonPath('medicine.medicineQty', 3)
            ->assertJsonPath('medicine.medicineRate', '16.00')
            ->assertJsonPath('medicine.version', 2)
            ->json('medicine');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/medicines/'.$create['medicineMasterID'], [
            'medicineCategoryID' => $category->medicineCategoryID,
            'medicineTypeID' => $type->medicineTypeID,
            'medicineName' => 'Should Invalidate',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('medicine.medicineName', 'ACILOC RD');

        $this->assertNotNull($stale['medicine']);

        $this->deleteJson('/api/medicines/'.$create['medicineMasterID'])->assertOk();

        $this->assertDatabaseHas('medicine_master', [
            'medicineMasterID' => $create['medicineMasterID'],
            'status' => MedicineMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['medicineMasterID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['medicineMasterID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['medicineMasterID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $this->restrictedUser();
        $this->postJson('/api/auth/login', [
            'login' => 'medicinerestricted@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->getJson('/api/medicines')->assertStatus(403);
        $this->postJson('/api/medicines', [
            'medicineCategoryID' => $this->category()->medicineCategoryID,
            'medicineTypeID' => $this->type()->medicineTypeID,
            'medicineName' => 'ACILOC RD',
        ])->assertStatus(403);
        $this->getJson('/api/medicines/dependencies')->assertStatus(403);
    }

    public function test_medicine_users_can_load_dependency_options_without_other_master_access(): void
    {
        $category = $this->category();
        $otherCategory = MedicineCategoryMaster::create(['medicineCategoryName' => 'Psychiatric']);
        $type = $this->type('TAB');
        $otherType = $this->type('SYRUP');

        $role = Role::create([
            'userRoleName' => 'Medicine Clerk',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        // Grant read on masters-medicinemaster, but NOT on the category/type masters.
        $menu = Menu::create([
            'menuName' => 'Medicine Master',
            'iconClass' => 'tabler-pills',
            'hrefAction' => 'masters-medicinemaster',
            'indexNo' => 1,
            'status' => 1,
        ]);

        FormButton::query()->forceCreate([
            'formButtonID' => 1,
            'formButtonName' => 'List',
            'buttonIDName' => 'list_form',
            'status' => 1,
        ]);

        $form = Form::firstOrCreate(
            ['formName' => 'masters-medicinemaster'],
            ['menuID' => $menu->menuID, 'status' => 1],
        );

        $allocation = FormButtonAllocation::firstOrCreate(
            ['formID' => $form->formID, 'formButtonID' => 1],
            ['status' => 1],
        );

        RoleAllocation::firstOrCreate(
            ['userRoleID' => $role->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
            ['status' => 1],
        );

        $user = User::factory()->create([
            'name' => 'Medicine Clerk',
            'email' => 'medicineclerk@demo.com',
            'user_name' => 'medicineclerk',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);

        $this->postJson('/api/auth/login', [
            'login' => 'medicineclerk@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->assertTrue($this->app->make(PermissionService::class)->can($user, 'read', 'masters-medicinemaster'));
        $this->assertFalse($this->app->make(PermissionService::class)->can($user, 'read', 'masters-medicinetype'));

        $this->getJson('/api/medicines/dependencies')
            ->assertOk()
            ->assertJsonCount(2, 'medicineCategories')
            ->assertJsonFragment(['medicineCategoryID' => $category->medicineCategoryID, 'medicineCategoryName' => 'General', 'status' => 1])
            ->assertJsonFragment(['medicineCategoryID' => $otherCategory->medicineCategoryID, 'medicineCategoryName' => 'Psychiatric', 'status' => 1])
            ->assertJsonCount(2, 'medicineTypes')
            ->assertJsonFragment(['medicineTypeID' => $type->medicineTypeID, 'medicineTypeName' => 'TAB', 'status' => 1])
            ->assertJsonFragment(['medicineTypeID' => $otherType->medicineTypeID, 'medicineTypeName' => 'SYRUP', 'status' => 1]);
    }
}

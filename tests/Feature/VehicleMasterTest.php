<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Form;
use App\Models\FormButton;
use App\Models\FormButtonAllocation;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Models\User;
use App\Models\VehicleMaster;
use App\Services\PermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VehicleMasterTest extends TestCase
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
            'email' => 'vehicleadmin@demo.com',
            'user_name' => 'vehicleadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'vehiclerestricted@demo.com',
            'user_name' => 'restricted',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => null,
        ]);
    }

    private function centerForAdmin(): Center
    {
        return Center::create(['centerName' => 'Main Center']);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    public function test_vehicles_require_authentication(): void
    {
        $this->getJson('/api/vehicles')->assertStatus(401);
        $this->postJson('/api/vehicles', ['vehicleNumber' => 'MH-12-AB-1234'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();
        $center = $this->centerForAdmin();

        $vehicle = VehicleMaster::create(['centerID' => $center->centerID, 'vehicleNumber' => 'MH-12-AB-1234']);

        $this->assertSame($admin->id, (int) $vehicle->createdUser);
        $this->assertSame($admin->id, (int) $vehicle->modifiedUser);
        $this->assertNotNull($vehicle->createdDateTime);
        $this->assertNotNull($vehicle->modifiedDateTime);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $center = $this->centerForAdmin();

        $this->postJson('/api/auth/login', [
            'login' => 'vehicleadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->postJson('/api/vehicles', ['centerID' => $center->centerID, 'vehicleNumber' => 'MH-12-AB-1234'])
            ->assertStatus(201)
            ->assertJsonPath('vehicle.createdUser', $admin->id)
            ->assertJsonPath('vehicle.modifiedUser', $admin->id)
            ->assertJsonPath('vehicle.centerID', $center->centerID);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);
        $center = $this->centerForAdmin();
        $otherCenter = Center::create(['centerName' => 'Branch Center']);

        $list = $this->getJson('/api/vehicles')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/vehicles', [
            'centerID' => $center->centerID,
            'vehicleNumber' => 'MH-12-AB-1234',
            'status' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('vehicle.vehicleNumber', 'MH-12-AB-1234')
            ->assertJsonPath('vehicle.centerID', $center->centerID)
            ->assertJsonPath('vehicle.status', 1)
            ->assertJsonPath('vehicle.createdUser', $admin->id)
            ->assertJsonPath('vehicle.modifiedUser', $admin->id)
            ->json('vehicle');

        $this->assertSame(1, $create['version']);

        // The list response carries the resolved center name and user name.
        $listRow = collect($this->getJson('/api/vehicles')->assertOk()->json('data'))
            ->firstWhere('vehicleID', $create['vehicleID']);
        $this->assertSame($center->centerName, $listRow['center']['centerName'] ?? null);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('vehicle_master', [
            'vehicleID' => $create['vehicleID'],
            'vehicleNumber' => 'MH-12-AB-1234',
            'centerID' => $center->centerID,
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/vehicles', ['centerID' => $center->centerID, 'vehicleNumber' => 'MH-12-AB-1234'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('vehicleNumber', $dupe['errors']);

        $invalid = $this->postJson('/api/vehicles', ['centerID' => $center->centerID, 'vehicleNumber' => 'AB@123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('vehicleNumber', $invalid['errors']);

        $missingCenter = $this->postJson('/api/vehicles', ['vehicleNumber' => 'MH-14-CD-5678'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('centerID', $missingCenter['errors']);

        $badCenter = $this->postJson('/api/vehicles', ['centerID' => 99999, 'vehicleNumber' => 'MH-15-CD-9999'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('centerID', $badCenter['errors']);

        $this->getJson('/api/vehicles/'.$create['vehicleID'])->assertOk();

        $update = $this->putJson('/api/vehicles/'.$create['vehicleID'], [
            'centerID' => $otherCenter->centerID,
            'vehicleNumber' => 'MH-12-AB-4321',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('vehicle.vehicleNumber', 'MH-12-AB-4321')
            ->assertJsonPath('vehicle.centerID', $otherCenter->centerID)
            ->assertJsonPath('vehicle.version', 2)
            ->json('vehicle');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/vehicles/'.$create['vehicleID'], [
            'centerID' => $center->centerID,
            'vehicleNumber' => 'Should Invalidate',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('vehicle.vehicleNumber', 'MH-12-AB-4321');

        $this->assertNotNull($stale['vehicle']);

        $this->deleteJson('/api/vehicles/'.$create['vehicleID'])->assertOk();

        $this->assertDatabaseHas('vehicle_master', [
            'vehicleID' => $create['vehicleID'],
            'status' => VehicleMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VEHICLE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['vehicleID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VEHICLE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['vehicleID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VEHICLE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['vehicleID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $this->restrictedUser();
        $this->postJson('/api/auth/login', [
            'login' => 'vehiclerestricted@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->getJson('/api/vehicles')->assertStatus(403);
        $this->postJson('/api/vehicles', ['centerID' => $this->centerForAdmin()->centerID, 'vehicleNumber' => 'MH-12-AB-1234'])->assertStatus(403);
        $this->getJson('/api/vehicles/centers')->assertStatus(403);
    }

    public function test_vehicle_users_can_load_center_options_without_acl_users_access(): void
    {
        $center = $this->centerForAdmin();
        $otherCenter = Center::create(['centerName' => 'Branch Center']);

        $role = Role::create([
            'userRoleName' => 'Vehicle Clerk',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => null,
            'modifiedDateTime' => null,
        ]);

        // Grant read on masters-vehicle, but NOT on acl-users.
        $menu = Menu::create([
            'menuName' => 'Vehicle Master',
            'iconClass' => 'tabler-truck',
            'hrefAction' => 'masters-vehicle',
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
            ['formName' => 'masters-vehicle'],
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
            'name' => 'Vehicle Clerk',
            'email' => 'vehicleclerk@demo.com',
            'user_name' => 'vehicleclerk',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);

        $this->postJson('/api/auth/login', [
            'login' => 'vehicleclerk@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->assertTrue($this->app->make(PermissionService::class)->can($user, 'read', 'masters-vehicle'));
        $this->assertFalse($this->app->make(PermissionService::class)->can($user, 'read', 'acl-users'));

        $this->getJson('/api/vehicles/centers')
            ->assertOk()
            ->assertJsonCount(2, 'centers')
            ->assertJsonFragment(['centerID' => $center->centerID, 'centerName' => 'Main Center', 'status' => 1])
            ->assertJsonFragment(['centerID' => $otherCenter->centerID, 'centerName' => 'Branch Center', 'status' => 1]);
    }
}

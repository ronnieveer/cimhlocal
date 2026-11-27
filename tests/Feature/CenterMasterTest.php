<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\LocationMaster;
use App\Models\Role;
use App\Models\StateMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CenterMasterTest extends TestCase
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
            'email' => 'centeradmin@demo.com',
            'user_name' => 'centeradmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'centerrestricted@demo.com',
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

    public function test_centers_require_authentication(): void
    {
        $this->getJson('/api/centers')->assertStatus(401);
        $this->postJson('/api/centers', ['centerName' => 'A Branch'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $state = StateMaster::create(['stateName' => 'Test State', 'status' => 1]);
        $location = LocationMaster::create(['locationName' => 'Test Location', 'stateID' => $state->stateID, 'status' => 1]);

        $center = Center::create(['centerName' => 'A Branch']);

        $this->assertSame($admin->id, (int) $center->createdUser);
        $this->assertSame($admin->id, (int) $center->modifiedUser);
        $this->assertNotNull($center->createdDateTime);
        $this->assertNotNull($center->modifiedDateTime);

        $center->update(['centerName' => 'B Branch']);

        $this->assertSame($admin->id, (int) $center->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $center->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $state = StateMaster::create(['stateName' => 'Test State', 'status' => 1]);
        $location = LocationMaster::create(['locationName' => 'Test Location', 'stateID' => $state->stateID, 'status' => 1]);

        $this->postJson('/api/centers', [
            'centerName' => 'A Branch',
            'locationID' => $location->locationID,
            'maxCapacity' => 50,
            'centerAddr' => 'CIMH Port Blair',
            'centerPincode' => 744101,
        ])
            ->assertStatus(201)
            ->assertJsonPath('center.createdUser', $admin->id)
            ->assertJsonPath('center.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $state = StateMaster::create(['stateName' => 'Test State', 'status' => 1]);
        $location = LocationMaster::create(['locationName' => 'Test Location', 'stateID' => $state->stateID, 'status' => 1]);

        $list = $this->getJson('/api/centers')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/centers', [
            'centerName' => 'A Branch',
            'locationID' => $location->locationID,
            'maxCapacity' => 50,
            'centerAddr' => 'CIMH Port Blair',
            'centerPincode' => 744101,
            'status' => 1,
        ])
            ->assertStatus(201)
            ->assertJsonPath('center.centerName', 'A Branch')
            ->assertJsonPath('center.locationID', $location->locationID)
            ->assertJsonPath('center.maxCapacity', 50)
            ->assertJsonPath('center.centerAddr', 'CIMH Port Blair')
            ->assertJsonPath('center.centerPincode', 744101)
            ->assertJsonPath('center.status', 1)
            ->assertJsonPath('center.createdUser', $admin->id)
            ->assertJsonPath('center.modifiedUser', $admin->id)
            ->json('center');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/centers')->assertOk()->json('data'))
            ->firstWhere('centerID', $create['centerID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('center_master', [
            'centerID' => $create['centerID'],
            'centerName' => 'A Branch',
            'locationID' => $location->locationID,
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/centers', ['centerName' => 'A Branch'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('centerName', $dupe['errors']);

        $invalid = $this->postJson('/api/centers', ['centerName' => 'Test 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('centerName', $invalid['errors']);

        $this->getJson('/api/centers/'.$create['centerID'])->assertOk();

        $update = $this->putJson('/api/centers/'.$create['centerID'], [
            'centerName' => 'B Branch',
            'locationID' => $location->locationID,
            'maxCapacity' => 100,
            'centerAddr' => 'CIMH Haddo',
            'centerPincode' => 744103,
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('center.centerName', 'B Branch')
            ->assertJsonPath('center.maxCapacity', 100)
            ->assertJsonPath('center.centerAddr', 'CIMH Haddo')
            ->assertJsonPath('center.centerPincode', 744103)
            ->assertJsonPath('center.version', 2)
            ->json('center');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/centers/'.$create['centerID'], [
            'centerName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('center.centerName', 'B Branch');

        $this->assertNotNull($stale['center']);

        $this->deleteJson('/api/centers/'.$create['centerID'])->assertOk();

        $this->assertDatabaseHas('center_master', [
            'centerID' => $create['centerID'],
            'status' => Center::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CENTER_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['centerID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CENTER_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['centerID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CENTER_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['centerID'],
        ]);
    }

    public function test_center_can_be_created_without_location(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/centers', [
            'centerName' => 'No Location Center',
            'status' => 1,
        ])
            ->assertStatus(201)
            ->assertJsonPath('center.locationID', null);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/centers')->assertStatus(403);
        $this->postJson('/api/centers', ['centerName' => 'A Branch'])->assertStatus(403);
    }

    public function test_list_filters_apply_to_every_column(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $state = StateMaster::create(['stateName' => 'Test State', 'status' => 1]);
        $north = LocationMaster::create(['locationName' => 'North', 'stateID' => $state->stateID, 'status' => 1]);
        $south = LocationMaster::create(['locationName' => 'South', 'stateID' => $state->stateID, 'status' => 1]);

        $alpha = Center::create([
            'centerName' => 'Alpha Center',
            'locationID' => $north->locationID,
            'maxCapacity' => 10,
            'centerAddr' => 'North Road',
            'centerPincode' => 744101,
            'status' => 1,
        ]);

        Center::create([
            'centerName' => 'Beta Center',
            'locationID' => $south->locationID,
            'maxCapacity' => 200,
            'centerAddr' => 'South Road',
            'centerPincode' => 744102,
            'status' => 1,
        ]);

        $this->getJson('/api/centers?centerID='.$alpha->centerID)
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/centers?centerName='.urlencode('Alpha').'&centerNameOp=contains')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/centers?centerName='.urlencode('Beta').'&centerNameOp=notContains')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.centerName', 'Alpha Center');

        $this->getJson('/api/centers?locationID='.$south->locationID)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.centerName', 'Beta Center');

        $this->getJson('/api/centers?maxCapacity=200')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.centerName', 'Beta Center');

        $this->getJson('/api/centers?centerAddr=North&centerAddrOp=startsWith')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.centerName', 'Alpha Center');

        $this->getJson('/api/centers?centerPincode=744101&centerPincodeOp=equals')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.centerName', 'Alpha Center');

        $this->getJson('/api/centers?modifiedUser='.$admin->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_numeric_filters_support_comparison_and_range_conditions(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $state = StateMaster::create(['stateName' => 'Range State', 'status' => 1]);
        $location = LocationMaster::create(['locationName' => 'Range', 'stateID' => $state->stateID, 'status' => 1]);

        $makeCenter = fn (string $name, int $capacity, int $pincode) => Center::create([
            'centerName' => $name,
            'locationID' => $location->locationID,
            'maxCapacity' => $capacity,
            'centerAddr' => $name.' Road',
            'centerPincode' => $pincode,
            'status' => 1,
        ]);

        $makeCenter('Low Center', 10, 744101);
        $makeCenter('Mid Center', 200, 744102);
        $makeCenter('High Center', 500, 744105);

        $assertNames = function (string $query, array $names) {
            $response = $this->getJson('/api/centers?'.$query)
                ->assertOk()
                ->assertJsonPath('meta.total', count($names));

            $this->assertEqualsCanonicalizing(
                $names,
                array_column($response->json('data'), 'centerName'),
            );
        };

        $assertNames('maxCapacity=200&maxCapacityOp=equals', ['Mid Center']);
        $assertNames('maxCapacity=200&maxCapacityOp=notEquals', ['Low Center', 'High Center']);
        $assertNames('maxCapacity=200&maxCapacityOp=greaterThan', ['High Center']);
        $assertNames('maxCapacity=200&maxCapacityOp=lessThan', ['Low Center']);
        $assertNames('maxCapacity=200&maxCapacityOp=greaterThanOrEquals', ['Mid Center', 'High Center']);
        $assertNames('maxCapacity=200&maxCapacityOp=lessThanOrEquals', ['Low Center', 'Mid Center']);
        $assertNames('maxCapacity=10&maxCapacityOp=between&maxCapacityTo=200', ['Low Center', 'Mid Center']);
        $assertNames('maxCapacity=10&maxCapacityOp=notBetween&maxCapacityTo=200', ['High Center']);
        $assertNames('maxCapacity=200&maxCapacityOp=between', ['Mid Center', 'High Center']);

        $assertNames('centerPincode=744101&centerPincodeOp=equals', ['Low Center']);
        $assertNames('centerPincode=744102&centerPincodeOp=between&centerPincodeTo=744105', ['Mid Center', 'High Center']);
        $assertNames('centerPincode=744102&centerPincodeOp=notBetween&centerPincodeTo=744105', ['Low Center']);
        $assertNames('centerPincode=744102&centerPincodeOp=greaterThan', ['High Center']);
        $assertNames('centerPincode=744102&centerPincodeOp=lessThan', ['Low Center']);
    }
}

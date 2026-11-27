<?php

namespace Tests\Feature;

use App\Models\LocationMaster;
use App\Models\Role;
use App\Models\StateMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LocationMasterTest extends TestCase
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
            'email' => 'locadmin@demo.com',
            'user_name' => 'locadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'locrestricted@demo.com',
            'user_name' => 'restricted',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => null,
        ]);
    }

    private function stateForAdmin(): StateMaster
    {
        // Direct model create (no logged-in user) - audit fields fall back to admin
        return StateMaster::create(['stateName' => 'Maharashtra']);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    public function test_locations_require_authentication(): void
    {
        $this->getJson('/api/locations')->assertStatus(401);
        $this->postJson('/api/locations', ['locationName' => 'Pune Branch'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();
        $state = $this->stateForAdmin();

        // No login - direct model usage (tinker/importer/seed) path.
        $location = LocationMaster::create(['locationName' => 'Kolhapur Branch', 'stateID' => $state->stateID]);

        $this->assertSame($admin->id, (int) $location->createdUser);
        $this->assertSame($admin->id, (int) $location->modifiedUser);
        $this->assertNotNull($location->createdDateTime);
        $this->assertNotNull($location->modifiedDateTime);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $state = $this->stateForAdmin();

        $this->postJson('/api/auth/login', [
            'login' => 'locadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->postJson('/api/locations', ['locationName' => 'Pune Branch', 'stateID' => $state->stateID])
            ->assertStatus(201)
            ->assertJsonPath('location.createdUser', $admin->id)
            ->assertJsonPath('location.modifiedUser', $admin->id)
            ->assertJsonPath('location.stateID', $state->stateID);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $state = $this->stateForAdmin();
        $otherState = StateMaster::create(['stateName' => 'Karnataka']);

        $this->postJson('/api/auth/login', [
            'login' => 'locadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $list = $this->getJson('/api/locations')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/locations', ['locationName' => 'Mumbai Branch', 'stateID' => $state->stateID, 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('location.locationName', 'Mumbai Branch')
            ->assertJsonPath('location.stateID', $state->stateID)
            ->assertJsonPath('location.status', 1)
            ->assertJsonPath('location.createdUser', $admin->id)
            ->assertJsonPath('location.modifiedUser', $admin->id)
            ->json('location');

        $this->assertSame(1, $create['version']);

        // The list response carries the resolved state name and user name.
        $listRow = collect($this->getJson('/api/locations')->assertOk()->json('data'))
            ->firstWhere('locationID', $create['locationID']);
        $this->assertSame($state->stateName, $listRow['state']['stateName'] ?? null);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('location_master', [
            'locationID' => $create['locationID'],
            'locationName' => 'Mumbai Branch',
            'stateID' => $state->stateID,
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/locations', ['locationName' => 'Mumbai Branch', 'stateID' => $state->stateID])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('locationName', $dupe['errors']);

        $invalid = $this->postJson('/api/locations', ['locationName' => 'Branch 123', 'stateID' => $state->stateID])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('locationName', $invalid['errors']);

        $missingState = $this->postJson('/api/locations', ['locationName' => 'No State Branch'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('stateID', $missingState['errors']);

        $this->getJson('/api/locations/'.$create['locationID'])->assertOk();

        $update = $this->putJson('/api/locations/'.$create['locationID'], [
            'locationName' => 'Mumbai Main Branch',
            'stateID' => $otherState->stateID,
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('location.locationName', 'Mumbai Main Branch')
            ->assertJsonPath('location.stateID', $otherState->stateID)
            ->assertJsonPath('location.version', 2)
            ->json('location');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/locations/'.$create['locationID'], [
            'locationName' => 'Should Not Save',
            'stateID' => $state->stateID,
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('location.locationName', 'Mumbai Main Branch');

        $this->assertNotNull($stale['location']);

        $this->deleteJson('/api/locations/'.$create['locationID'])->assertOk();

        $this->assertDatabaseHas('location_master', [
            'locationID' => $create['locationID'],
            'status' => LocationMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'LOCATION_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['locationID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'LOCATION_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['locationID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'LOCATION_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['locationID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $this->restrictedUser();
        $this->postJson('/api/auth/login', [
            'login' => 'locrestricted@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->getJson('/api/locations')->assertStatus(403);
        $this->postJson('/api/locations', ['locationName' => 'Pune Branch', 'stateID' => $this->stateForAdmin()->stateID])->assertStatus(403);
    }
}

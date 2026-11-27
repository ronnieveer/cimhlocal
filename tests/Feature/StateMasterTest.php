<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\StateMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StateMasterTest extends TestCase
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
            'email' => 'stateadmin@demo.com',
            'user_name' => 'stateadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'staterestricted@demo.com',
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

    public function test_states_require_authentication(): void
    {
        $this->getJson('/api/states')->assertStatus(401);
        $this->postJson('/api/states', ['stateName' => 'Maharashtra'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        // No login - direct model usage (tinker/importer/seed) path.
        $state = StateMaster::create(['stateName' => 'Goa']);

        $this->assertSame($admin->id, (int) $state->createdUser);
        $this->assertSame($admin->id, (int) $state->modifiedUser);
        $this->assertNotNull($state->createdDateTime);
        $this->assertNotNull($state->modifiedDateTime);

        // created fields survive a later edit untouched.
        $state->update(['stateName' => 'Goa Coast']);

        $this->assertSame($admin->id, (int) $state->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $state->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'stateadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->postJson('/api/states', ['stateName' => 'Maharashtra'])
            ->assertStatus(201)
            ->assertJsonPath('state.createdUser', $admin->id)
            ->assertJsonPath('state.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'stateadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $list = $this->getJson('/api/states')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/states', ['stateName' => 'Karnataka', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('state.stateName', 'Karnataka')
            ->assertJsonPath('state.status', 1)
            ->assertJsonPath('state.createdUser', $admin->id)
            ->assertJsonPath('state.modifiedUser', $admin->id)
            ->json('state');

        $this->assertSame(1, $create['version']);

        // The list response carries the resolved user name the frontend shows.
        $listRow = collect($this->getJson('/api/states')->assertOk()->json('data'))
            ->firstWhere('stateID', $create['stateID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('state_master', [
            'stateID' => $create['stateID'],
            'stateName' => 'Karnataka',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/states', ['stateName' => 'Karnataka'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('stateName', $dupe['errors']);

        $invalid = $this->postJson('/api/states', ['stateName' => 'Karnataka 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('stateName', $invalid['errors']);

        $this->getJson('/api/states/'.$create['stateID'])->assertOk();

        $update = $this->putJson('/api/states/'.$create['stateID'], [
            'stateName' => 'Karnataka State',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('state.stateName', 'Karnataka State')
            ->assertJsonPath('state.version', 2)
            ->json('state');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/states/'.$create['stateID'], [
            'stateName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('state.stateName', 'Karnataka State');

        $this->assertNotNull($stale['state']);

        $this->deleteJson('/api/states/'.$create['stateID'])->assertOk();

        $this->assertDatabaseHas('state_master', [
            'stateID' => $create['stateID'],
            'status' => StateMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'STATE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['stateID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'STATE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['stateID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'STATE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['stateID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $this->restrictedUser();
        $this->postJson('/api/auth/login', [
            'login' => 'staterestricted@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->getJson('/api/states')->assertStatus(403);
        $this->postJson('/api/states', ['stateName' => 'Kerala'])->assertStatus(403);
    }
}

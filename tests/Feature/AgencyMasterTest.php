<?php

namespace Tests\Feature;

use App\Models\AgencyMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AgencyMasterTest extends TestCase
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
            'email' => 'agencyadmin@demo.com',
            'user_name' => 'agencyadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'agencyrestricted@demo.com',
            'user_name' => 'agencyrestricted',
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

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'agencyName' => 'City Agency',
            'agencyAddress' => 'Market Road',
            'city' => 'Pune',
            'contactPersonName' => 'John Doe',
            'contactPersonDesignation' => 'Manager',
            'status' => 1,
        ], $overrides);
    }

    public function test_agencies_require_authentication(): void
    {
        $this->getJson('/api/agencies')->assertStatus(401);
        $this->postJson('/api/agencies', ['agencyName' => 'City Agency'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $agency = AgencyMaster::create($this->payload());

        $this->assertSame($admin->id, (int) $agency->createdUser);
        $this->assertSame($admin->id, (int) $agency->modifiedUser);
        $this->assertNotNull($agency->createdDateTime);
        $this->assertNotNull($agency->modifiedDateTime);

        $agency->update(['agencyName' => 'Town Agency']);

        $this->assertSame($admin->id, (int) $agency->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $agency->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/agencies', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('agency.createdUser', $admin->id)
            ->assertJsonPath('agency.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/agencies')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/agencies', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('agency.agencyName', 'City Agency')
            ->assertJsonPath('agency.status', 1)
            ->assertJsonPath('agency.createdUser', $admin->id)
            ->assertJsonPath('agency.modifiedUser', $admin->id)
            ->json('agency');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/agencies')->assertOk()->json('data'))
            ->firstWhere('agencyID', $create['agencyID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('agency_master', [
            'agencyID' => $create['agencyID'],
            'agencyName' => 'City Agency',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/agencies', $this->payload())
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('agencyName', $dupe['errors']);

        $invalid = $this->postJson('/api/agencies', $this->payload(['agencyName' => 'City@Agency']))
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('agencyName', $invalid['errors']);

        $this->getJson('/api/agencies/'.$create['agencyID'])->assertOk();

        $update = $this->putJson('/api/agencies/'.$create['agencyID'], $this->payload([
            'agencyName' => 'Town Agency',
            'version' => $create['version'],
        ]))->assertOk()
            ->assertJsonPath('agency.agencyName', 'Town Agency')
            ->assertJsonPath('agency.version', 2)
            ->json('agency');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/agencies/'.$create['agencyID'], $this->payload([
            'agencyName' => 'Should Not Save',
            'version' => $create['version'],
        ]))->assertStatus(409)
            ->assertJsonPath('agency.agencyName', 'Town Agency');

        $this->assertNotNull($stale['agency']);

        $this->deleteJson('/api/agencies/'.$create['agencyID'])->assertOk();

        $this->assertDatabaseHas('agency_master', [
            'agencyID' => $create['agencyID'],
            'status' => AgencyMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'AGENCY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['agencyID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'AGENCY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['agencyID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'AGENCY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['agencyID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/agencies')->assertStatus(403);
        $this->postJson('/api/agencies', $this->payload())->assertStatus(403);
    }
}

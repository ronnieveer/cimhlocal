<?php

namespace Tests\Feature;

use App\Models\RelationMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RelationMasterTest extends TestCase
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
            'email' => 'relationadmin@demo.com',
            'user_name' => 'relationadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'relationrestricted@demo.com',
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

    public function test_relations_require_authentication(): void
    {
        $this->getJson('/api/relations')->assertStatus(401);
        $this->postJson('/api/relations', ['relationName' => 'Father'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $relation = RelationMaster::create(['relationName' => 'Father']);

        $this->assertSame($admin->id, (int) $relation->createdUser);
        $this->assertSame($admin->id, (int) $relation->modifiedUser);
        $this->assertNotNull($relation->createdDateTime);
        $this->assertNotNull($relation->modifiedDateTime);

        $relation->update(['relationName' => 'Guardian']);

        $this->assertSame($admin->id, (int) $relation->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $relation->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/relations', ['relationName' => 'Father'])
            ->assertStatus(201)
            ->assertJsonPath('relation.createdUser', $admin->id)
            ->assertJsonPath('relation.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/relations')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/relations', ['relationName' => 'Father', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('relation.relationName', 'Father')
            ->assertJsonPath('relation.status', 1)
            ->assertJsonPath('relation.createdUser', $admin->id)
            ->assertJsonPath('relation.modifiedUser', $admin->id)
            ->json('relation');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/relations')->assertOk()->json('data'))
            ->firstWhere('relationID', $create['relationID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('relation_master', [
            'relationID' => $create['relationID'],
            'relationName' => 'Father',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/relations', ['relationName' => 'Father'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('relationName', $dupe['errors']);

        $invalid = $this->postJson('/api/relations', ['relationName' => 'Father 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('relationName', $invalid['errors']);

        $this->getJson('/api/relations/'.$create['relationID'])->assertOk();

        $update = $this->putJson('/api/relations/'.$create['relationID'], [
            'relationName' => 'Guardian',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('relation.relationName', 'Guardian')
            ->assertJsonPath('relation.version', 2)
            ->json('relation');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/relations/'.$create['relationID'], [
            'relationName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('relation.relationName', 'Guardian');

        $this->assertNotNull($stale['relation']);

        $this->deleteJson('/api/relations/'.$create['relationID'])->assertOk();

        $this->assertDatabaseHas('relation_master', [
            'relationID' => $create['relationID'],
            'status' => RelationMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'RELATION_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['relationID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'RELATION_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['relationID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'RELATION_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['relationID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/relations')->assertStatus(403);
        $this->postJson('/api/relations', ['relationName' => 'Father'])->assertStatus(403);
    }
}

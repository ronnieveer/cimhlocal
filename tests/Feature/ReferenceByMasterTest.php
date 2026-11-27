<?php

namespace Tests\Feature;

use App\Models\ReferenceByMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReferenceByMasterTest extends TestCase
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
            'email' => 'referencebyadmin@demo.com',
            'user_name' => 'referencebyadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'referencebyrestricted@demo.com',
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

    public function test_reference_bys_require_authentication(): void
    {
        $this->getJson('/api/referencebys')->assertStatus(401);
        $this->postJson('/api/referencebys', ['referenceByName' => 'Walk In'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $referenceby = ReferenceByMaster::create(['referenceByName' => 'Walk In']);

        $this->assertSame($admin->id, (int) $referenceby->createdUser);
        $this->assertSame($admin->id, (int) $referenceby->modifiedUser);
        $this->assertNotNull($referenceby->createdDateTime);
        $this->assertNotNull($referenceby->modifiedDateTime);

        $referenceby->update(['referenceByName' => 'Referred']);

        $this->assertSame($admin->id, (int) $referenceby->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $referenceby->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/referencebys', ['referenceByName' => 'Walk In'])
            ->assertStatus(201)
            ->assertJsonPath('referenceby.createdUser', $admin->id)
            ->assertJsonPath('referenceby.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/referencebys')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/referencebys', ['referenceByName' => 'Walk In', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('referenceby.referenceByName', 'Walk In')
            ->assertJsonPath('referenceby.status', 1)
            ->assertJsonPath('referenceby.createdUser', $admin->id)
            ->assertJsonPath('referenceby.modifiedUser', $admin->id)
            ->json('referenceby');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/referencebys')->assertOk()->json('data'))
            ->firstWhere('referenceByID', $create['referenceByID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('referenceby_master', [
            'referenceByID' => $create['referenceByID'],
            'referenceByName' => 'Walk In',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/referencebys', ['referenceByName' => 'Walk In'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('referenceByName', $dupe['errors']);

        $invalid = $this->postJson('/api/referencebys', ['referenceByName' => 'Walk In 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('referenceByName', $invalid['errors']);

        $this->getJson('/api/referencebys/'.$create['referenceByID'])->assertOk();

        $update = $this->putJson('/api/referencebys/'.$create['referenceByID'], [
            'referenceByName' => 'Referred',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('referenceby.referenceByName', 'Referred')
            ->assertJsonPath('referenceby.version', 2)
            ->json('referenceby');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/referencebys/'.$create['referenceByID'], [
            'referenceByName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('referenceby.referenceByName', 'Referred');

        $this->assertNotNull($stale['referenceby']);

        $this->deleteJson('/api/referencebys/'.$create['referenceByID'])->assertOk();

        $this->assertDatabaseHas('referenceby_master', [
            'referenceByID' => $create['referenceByID'],
            'status' => ReferenceByMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'REFERENCEBY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['referenceByID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'REFERENCEBY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['referenceByID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'REFERENCEBY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['referenceByID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/referencebys')->assertStatus(403);
        $this->postJson('/api/referencebys', ['referenceByName' => 'Walk In'])->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\DctReferenceList;
use App\Models\DoctorMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DctReferenceListTest extends TestCase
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
            'email' => 'dctadmin@demo.com',
            'user_name' => 'dctadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'dctrestricted@demo.com',
            'user_name' => 'dctrestricted',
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
            'doctorID' => DoctorMaster::create(['doctorName' => 'Dr Test'])->doctorID,
            'srno' => 'SR-01',
            'amount' => 1500,
            'status' => 1,
        ], $overrides);
    }

    public function test_dct_references_require_authentication(): void
    {
        $this->getJson('/api/dctreferences')->assertStatus(401);
        $this->postJson('/api/dctreferences', ['srno' => 'SR-01'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $dctReference = DctReferenceList::create($this->payload());

        $this->assertSame($admin->id, (int) $dctReference->createdUser);
        $this->assertSame($admin->id, (int) $dctReference->modifiedUser);
        $this->assertNotNull($dctReference->createdDateTime);
        $this->assertNotNull($dctReference->modifiedDateTime);

        $dctReference->update(['srno' => 'SR-02']);

        $this->assertSame($admin->id, (int) $dctReference->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $dctReference->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/dctreferences', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('dctreference.createdUser', $admin->id)
            ->assertJsonPath('dctreference.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/dctreferences')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/dctreferences', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('dctreference.srno', 'SR-01')
            ->assertJsonPath('dctreference.status', 1)
            ->assertJsonPath('dctreference.createdUser', $admin->id)
            ->assertJsonPath('dctreference.modifiedUser', $admin->id)
            ->json('dctreference');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/dctreferences')->assertOk()->json('data'))
            ->firstWhere('dctReferenceListID', $create['dctReferenceListID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('dct_reference_list', [
            'dctReferenceListID' => $create['dctReferenceListID'],
            'srno' => 'SR-01',
            'status' => 1,
            'version' => 1,
        ]);

        $invalid = $this->postJson('/api/dctreferences', $this->payload(['doctorID' => 999999]))
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('doctorID', $invalid['errors']);

        $this->getJson('/api/dctreferences/'.$create['dctReferenceListID'])->assertOk();

        $update = $this->putJson('/api/dctreferences/'.$create['dctReferenceListID'], $this->payload([
            'srno' => 'SR-02',
            'version' => $create['version'],
        ]))->assertOk()
            ->assertJsonPath('dctreference.srno', 'SR-02')
            ->assertJsonPath('dctreference.version', 2)
            ->json('dctreference');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/dctreferences/'.$create['dctReferenceListID'], $this->payload([
            'srno' => 'Should Not Save',
            'version' => $create['version'],
        ]))->assertStatus(409)
            ->assertJsonPath('dctreference.srno', 'SR-02');

        $this->assertNotNull($stale['dctreference']);

        $this->deleteJson('/api/dctreferences/'.$create['dctReferenceListID'])->assertOk();

        $this->assertDatabaseHas('dct_reference_list', [
            'dctReferenceListID' => $create['dctReferenceListID'],
            'status' => DctReferenceList::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DCT_REFERENCE_LIST',
            'action' => 'CREATE',
            'entity_id' => $create['dctReferenceListID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DCT_REFERENCE_LIST',
            'action' => 'UPDATE',
            'entity_id' => $create['dctReferenceListID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DCT_REFERENCE_LIST',
            'action' => 'DELETE',
            'entity_id' => $create['dctReferenceListID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/dctreferences')->assertStatus(403);
        $this->postJson('/api/dctreferences', $this->payload())->assertStatus(403);
    }
}

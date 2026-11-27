<?php

namespace Tests\Feature;

use App\Models\DocTypeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DocTypeMasterTest extends TestCase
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
            'email' => 'doctypemasteradmin@demo.com',
            'user_name' => 'doctypemasteradmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'doctypemasterrestricted@demo.com',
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

    public function test_doctypes_require_authentication(): void
    {
        $this->getJson('/api/doctypes')->assertStatus(401);
        $this->postJson('/api/doctypes', ['docTypeName' => 'Father'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $docType = DocTypeMaster::create(['docTypeName' => 'Father']);

        $this->assertSame($admin->id, (int) $docType->createdUser);
        $this->assertSame($admin->id, (int) $docType->modifiedUser);
        $this->assertNotNull($docType->createdDateTime);
        $this->assertNotNull($docType->modifiedDateTime);

        $docType->update(['docTypeName' => 'Guardian']);

        $this->assertSame($admin->id, (int) $docType->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $docType->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/doctypes', ['docTypeName' => 'Father'])
            ->assertStatus(201)
            ->assertJsonPath('docType.createdUser', $admin->id)
            ->assertJsonPath('docType.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/doctypes')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/doctypes', ['docTypeName' => 'Father', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('docType.docTypeName', 'Father')
            ->assertJsonPath('docType.status', 1)
            ->assertJsonPath('docType.createdUser', $admin->id)
            ->assertJsonPath('docType.modifiedUser', $admin->id)
            ->json('docType');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/doctypes')->assertOk()->json('data'))
            ->firstWhere('docTypeID', $create['docTypeID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('doctype_master', [
            'docTypeID' => $create['docTypeID'],
            'docTypeName' => 'Father',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/doctypes', ['docTypeName' => 'Father'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('docTypeName', $dupe['errors']);

        $invalid = $this->postJson('/api/doctypes', ['docTypeName' => 'Father 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('docTypeName', $invalid['errors']);

        $this->getJson('/api/doctypes/'.$create['docTypeID'])->assertOk();

        $update = $this->putJson('/api/doctypes/'.$create['docTypeID'], [
            'docTypeName' => 'Guardian',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('docType.docTypeName', 'Guardian')
            ->assertJsonPath('docType.version', 2)
            ->json('docType');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/doctypes/'.$create['docTypeID'], [
            'docTypeName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('docType.docTypeName', 'Guardian');

        $this->assertNotNull($stale['docType']);

        $this->deleteJson('/api/doctypes/'.$create['docTypeID'])->assertOk();

        $this->assertDatabaseHas('doctype_master', [
            'docTypeID' => $create['docTypeID'],
            'status' => DocTypeMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DOCTYPE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['docTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DOCTYPE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['docTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DOCTYPE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['docTypeID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/doctypes')->assertStatus(403);
        $this->postJson('/api/doctypes', ['docTypeName' => 'Father'])->assertStatus(403);
    }
}

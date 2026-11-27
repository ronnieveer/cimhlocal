<?php

namespace Tests\Feature;

use App\Models\EducationTypeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EducationTypeMasterTest extends TestCase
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
            'email' => 'educationtypeadmin@demo.com',
            'user_name' => 'educationtypeadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'educationtyperestricted@demo.com',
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

    public function test_educationtypes_require_authentication(): void
    {
        $this->getJson('/api/educationtypes')->assertStatus(401);
        $this->postJson('/api/educationtypes', ['educationTypeName' => 'Father'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $educationType = EducationTypeMaster::create(['educationTypeName' => 'Father']);

        $this->assertSame($admin->id, (int) $educationType->createdUser);
        $this->assertSame($admin->id, (int) $educationType->modifiedUser);
        $this->assertNotNull($educationType->createdDateTime);
        $this->assertNotNull($educationType->modifiedDateTime);

        $educationType->update(['educationTypeName' => 'Guardian']);

        $this->assertSame($admin->id, (int) $educationType->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $educationType->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/educationtypes', ['educationTypeName' => 'Father'])
            ->assertStatus(201)
            ->assertJsonPath('educationType.createdUser', $admin->id)
            ->assertJsonPath('educationType.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/educationtypes')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/educationtypes', ['educationTypeName' => 'Father', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('educationType.educationTypeName', 'Father')
            ->assertJsonPath('educationType.status', 1)
            ->assertJsonPath('educationType.createdUser', $admin->id)
            ->assertJsonPath('educationType.modifiedUser', $admin->id)
            ->json('educationType');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/educationtypes')->assertOk()->json('data'))
            ->firstWhere('educationTypeID', $create['educationTypeID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('educationtype_master', [
            'educationTypeID' => $create['educationTypeID'],
            'educationTypeName' => 'Father',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/educationtypes', ['educationTypeName' => 'Father'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('educationTypeName', $dupe['errors']);

        $invalid = $this->postJson('/api/educationtypes', ['educationTypeName' => 'Test 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('educationTypeName', $invalid['errors']);

        $this->getJson('/api/educationtypes/'.$create['educationTypeID'])->assertOk();

        $update = $this->putJson('/api/educationtypes/'.$create['educationTypeID'], [
            'educationTypeName' => 'Guardian',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('educationType.educationTypeName', 'Guardian')
            ->assertJsonPath('educationType.version', 2)
            ->json('educationType');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/educationtypes/'.$create['educationTypeID'], [
            'educationTypeName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('educationType.educationTypeName', 'Guardian');

        $this->assertNotNull($stale['educationType']);

        $this->deleteJson('/api/educationtypes/'.$create['educationTypeID'])->assertOk();

        $this->assertDatabaseHas('educationtype_master', [
            'educationTypeID' => $create['educationTypeID'],
            'status' => EducationTypeMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EDUCATIONTYPE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['educationTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EDUCATIONTYPE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['educationTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'EDUCATIONTYPE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['educationTypeID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/educationtypes')->assertStatus(403);
        $this->postJson('/api/educationtypes', ['educationTypeName' => 'Father'])->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ContactTypeMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ContactTypeMasterTest extends TestCase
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
            'email' => 'contacttypeadmin@demo.com',
            'user_name' => 'contacttypeadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'contacttyperestricted@demo.com',
            'user_name' => 'contacttyperestricted',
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

    public function test_contact_types_require_authentication(): void
    {
        $this->getJson('/api/contacttypes')->assertStatus(401);
        $this->postJson('/api/contacttypes', ['contactType' => 'Residence'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $contacttype = ContactTypeMaster::create(['contactType' => 'Residence']);

        $this->assertSame($admin->id, (int) $contacttype->createdUser);
        $this->assertSame($admin->id, (int) $contacttype->modifiedUser);
        $this->assertNotNull($contacttype->createdDateTime);
        $this->assertNotNull($contacttype->modifiedDateTime);

        $contacttype->update(['contactType' => 'Office']);

        $this->assertSame($admin->id, (int) $contacttype->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $contacttype->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/contacttypes', ['contactType' => 'Residence'])
            ->assertStatus(201)
            ->assertJsonPath('contacttype.createdUser', $admin->id)
            ->assertJsonPath('contacttype.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/contacttypes')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/contacttypes', ['contactType' => 'Residence', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('contacttype.contactType', 'Residence')
            ->assertJsonPath('contacttype.status', 1)
            ->assertJsonPath('contacttype.createdUser', $admin->id)
            ->assertJsonPath('contacttype.modifiedUser', $admin->id)
            ->json('contacttype');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/contacttypes')->assertOk()->json('data'))
            ->firstWhere('contactTypeID', $create['contactTypeID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('contacttype_master', [
            'contactTypeID' => $create['contactTypeID'],
            'contactType' => 'Residence',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/contacttypes', ['contactType' => 'Residence'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('contactType', $dupe['errors']);

        $invalid = $this->postJson('/api/contacttypes', ['contactType' => 'Residence 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('contactType', $invalid['errors']);

        $this->getJson('/api/contacttypes/'.$create['contactTypeID'])->assertOk();

        $update = $this->putJson('/api/contacttypes/'.$create['contactTypeID'], [
            'contactType' => 'Office',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('contacttype.contactType', 'Office')
            ->assertJsonPath('contacttype.version', 2)
            ->json('contacttype');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/contacttypes/'.$create['contactTypeID'], [
            'contactType' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('contacttype.contactType', 'Office');

        $this->assertNotNull($stale['contacttype']);

        $this->deleteJson('/api/contacttypes/'.$create['contactTypeID'])->assertOk();

        $this->assertDatabaseHas('contacttype_master', [
            'contactTypeID' => $create['contactTypeID'],
            'status' => ContactTypeMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CONTACTTYPE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['contactTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CONTACTTYPE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['contactTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CONTACTTYPE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['contactTypeID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/contacttypes')->assertStatus(403);
        $this->postJson('/api/contacttypes', ['contactType' => 'Residence'])->assertStatus(403);
    }
}

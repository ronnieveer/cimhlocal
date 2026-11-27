<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\TitlePrefixMaster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TitlePrefixMasterTest extends TestCase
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
            'email' => 'titleprefixadmin@demo.com',
            'user_name' => 'titleprefixadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'titleprefixrestricted@demo.com',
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

    public function test_titleprefixes_require_authentication(): void
    {
        $this->getJson('/api/titleprefixes')->assertStatus(401);
        $this->postJson('/api/titleprefixes', ['titleName' => 'Father'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $titlePrefix = TitlePrefixMaster::create(['titleName' => 'Father']);

        $this->assertSame($admin->id, (int) $titlePrefix->createdUser);
        $this->assertSame($admin->id, (int) $titlePrefix->modifiedUser);
        $this->assertNotNull($titlePrefix->createdDateTime);
        $this->assertNotNull($titlePrefix->modifiedDateTime);

        $titlePrefix->update(['titleName' => 'Guardian']);

        $this->assertSame($admin->id, (int) $titlePrefix->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $titlePrefix->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/titleprefixes', ['titleName' => 'Father'])
            ->assertStatus(201)
            ->assertJsonPath('titlePrefix.createdUser', $admin->id)
            ->assertJsonPath('titlePrefix.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/titleprefixes')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/titleprefixes', ['titleName' => 'Father', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('titlePrefix.titleName', 'Father')
            ->assertJsonPath('titlePrefix.status', 1)
            ->assertJsonPath('titlePrefix.createdUser', $admin->id)
            ->assertJsonPath('titlePrefix.modifiedUser', $admin->id)
            ->json('titlePrefix');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/titleprefixes')->assertOk()->json('data'))
            ->firstWhere('titleID', $create['titleID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('titleprefix_master', [
            'titleID' => $create['titleID'],
            'titleName' => 'Father',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/titleprefixes', ['titleName' => 'Father'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('titleName', $dupe['errors']);

        $invalid = $this->postJson('/api/titleprefixes', ['titleName' => 'Test123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('titleName', $invalid['errors']);

        $this->getJson('/api/titleprefixes/'.$create['titleID'])->assertOk();

        $update = $this->putJson('/api/titleprefixes/'.$create['titleID'], [
            'titleName' => 'Guardian',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('titlePrefix.titleName', 'Guardian')
            ->assertJsonPath('titlePrefix.version', 2)
            ->json('titlePrefix');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/titleprefixes/'.$create['titleID'], [
            'titleName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('titlePrefix.titleName', 'Guardian');

        $this->assertNotNull($stale['titlePrefix']);

        $this->deleteJson('/api/titleprefixes/'.$create['titleID'])->assertOk();

        $this->assertDatabaseHas('titleprefix_master', [
            'titleID' => $create['titleID'],
            'status' => TitlePrefixMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'TITLEPREFIX_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['titleID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'TITLEPREFIX_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['titleID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'TITLEPREFIX_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['titleID'],
        ]);
    }

    public function test_regex_accepts_period_prefixes(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/titleprefixes', ['titleName' => 'Mr.'])
            ->assertStatus(201)
            ->assertJsonPath('titlePrefix.titleName', 'Mr.');

        $this->postJson('/api/titleprefixes', ['titleName' => 'Dr.'])
            ->assertStatus(201)
            ->assertJsonPath('titlePrefix.titleName', 'Dr.');
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/titleprefixes')->assertStatus(403);
        $this->postJson('/api/titleprefixes', ['titleName' => 'Father'])->assertStatus(403);
    }
}

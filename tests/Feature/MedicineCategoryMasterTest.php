<?php

namespace Tests\Feature;

use App\Models\MedicineCategoryMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MedicineCategoryMasterTest extends TestCase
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
            'email' => 'medicinecategoryadmin@demo.com',
            'user_name' => 'medicinecategoryadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'medicinecategoryrestricted@demo.com',
            'user_name' => 'medicinecategoryrestricted',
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

    public function test_medicine_categories_require_authentication(): void
    {
        $this->getJson('/api/medicinecategories')->assertStatus(401);
        $this->postJson('/api/medicinecategories', ['medicineCategoryName' => 'Antibiotics'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $medicinecategory = MedicineCategoryMaster::create(['medicineCategoryName' => 'Antibiotics']);

        $this->assertSame($admin->id, (int) $medicinecategory->createdUser);
        $this->assertSame($admin->id, (int) $medicinecategory->modifiedUser);
        $this->assertNotNull($medicinecategory->createdDateTime);
        $this->assertNotNull($medicinecategory->modifiedDateTime);

        $medicinecategory->update(['medicineCategoryName' => 'Analgesics']);

        $this->assertSame($admin->id, (int) $medicinecategory->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $medicinecategory->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/medicinecategories', ['medicineCategoryName' => 'Antibiotics'])
            ->assertStatus(201)
            ->assertJsonPath('medicinecategory.createdUser', $admin->id)
            ->assertJsonPath('medicinecategory.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/medicinecategories')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/medicinecategories', ['medicineCategoryName' => 'Antibiotics', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('medicinecategory.medicineCategoryName', 'Antibiotics')
            ->assertJsonPath('medicinecategory.status', 1)
            ->assertJsonPath('medicinecategory.createdUser', $admin->id)
            ->assertJsonPath('medicinecategory.modifiedUser', $admin->id)
            ->json('medicinecategory');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/medicinecategories')->assertOk()->json('data'))
            ->firstWhere('medicineCategoryID', $create['medicineCategoryID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('medicine_category_master', [
            'medicineCategoryID' => $create['medicineCategoryID'],
            'medicineCategoryName' => 'Antibiotics',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/medicinecategories', ['medicineCategoryName' => 'Antibiotics'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineCategoryName', $dupe['errors']);

        $invalid = $this->postJson('/api/medicinecategories', ['medicineCategoryName' => 'Antibiotics 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('medicineCategoryName', $invalid['errors']);

        $this->getJson('/api/medicinecategories/'.$create['medicineCategoryID'])->assertOk();

        $update = $this->putJson('/api/medicinecategories/'.$create['medicineCategoryID'], [
            'medicineCategoryName' => 'Analgesics',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('medicinecategory.medicineCategoryName', 'Analgesics')
            ->assertJsonPath('medicinecategory.version', 2)
            ->json('medicinecategory');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/medicinecategories/'.$create['medicineCategoryID'], [
            'medicineCategoryName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('medicinecategory.medicineCategoryName', 'Analgesics');

        $this->assertNotNull($stale['medicinecategory']);

        $this->deleteJson('/api/medicinecategories/'.$create['medicineCategoryID'])->assertOk();

        $this->assertDatabaseHas('medicine_category_master', [
            'medicineCategoryID' => $create['medicineCategoryID'],
            'status' => MedicineCategoryMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINECATEGORY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['medicineCategoryID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINECATEGORY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['medicineCategoryID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MEDICINECATEGORY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['medicineCategoryID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/medicinecategories')->assertStatus(403);
        $this->postJson('/api/medicinecategories', ['medicineCategoryName' => 'Antibiotics'])->assertStatus(403);
    }
}

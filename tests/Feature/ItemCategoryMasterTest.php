<?php

namespace Tests\Feature;

use App\Models\ItemCategoryMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ItemCategoryMasterTest extends TestCase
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
            'email' => 'itemcatadmin@demo.com',
            'user_name' => 'itemcatadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'itemcatrestricted@demo.com',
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

    public function test_item_categories_require_authentication(): void
    {
        $this->getJson('/api/itemcategories')->assertStatus(401);
        $this->postJson('/api/itemcategories', ['itemCategoryName' => 'Medicines'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $itemcategory = ItemCategoryMaster::create(['itemCategoryName' => 'Medicines']);

        $this->assertSame($admin->id, (int) $itemcategory->createdUser);
        $this->assertSame($admin->id, (int) $itemcategory->modifiedUser);
        $this->assertNotNull($itemcategory->createdDateTime);
        $this->assertNotNull($itemcategory->modifiedDateTime);

        $itemcategory->update(['itemCategoryName' => 'Surgicals']);

        $this->assertSame($admin->id, (int) $itemcategory->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $itemcategory->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/itemcategories', ['itemCategoryName' => 'Medicines'])
            ->assertStatus(201)
            ->assertJsonPath('itemcategory.createdUser', $admin->id)
            ->assertJsonPath('itemcategory.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/itemcategories')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/itemcategories', ['itemCategoryName' => 'Medicines', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('itemcategory.itemCategoryName', 'Medicines')
            ->assertJsonPath('itemcategory.status', 1)
            ->assertJsonPath('itemcategory.createdUser', $admin->id)
            ->assertJsonPath('itemcategory.modifiedUser', $admin->id)
            ->json('itemcategory');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/itemcategories')->assertOk()->json('data'))
            ->firstWhere('itemCategoryID', $create['itemCategoryID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('itemcategory_master', [
            'itemCategoryID' => $create['itemCategoryID'],
            'itemCategoryName' => 'Medicines',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/itemcategories', ['itemCategoryName' => 'Medicines'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('itemCategoryName', $dupe['errors']);

        $invalid = $this->postJson('/api/itemcategories', ['itemCategoryName' => 'Medicines 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('itemCategoryName', $invalid['errors']);

        $this->getJson('/api/itemcategories/'.$create['itemCategoryID'])->assertOk();

        $update = $this->putJson('/api/itemcategories/'.$create['itemCategoryID'], [
            'itemCategoryName' => 'Surgicals',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('itemcategory.itemCategoryName', 'Surgicals')
            ->assertJsonPath('itemcategory.version', 2)
            ->json('itemcategory');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/itemcategories/'.$create['itemCategoryID'], [
            'itemCategoryName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('itemcategory.itemCategoryName', 'Surgicals');

        $this->assertNotNull($stale['itemcategory']);

        $this->deleteJson('/api/itemcategories/'.$create['itemCategoryID'])->assertOk();

        $this->assertDatabaseHas('itemcategory_master', [
            'itemCategoryID' => $create['itemCategoryID'],
            'status' => ItemCategoryMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'ITEMCATEGORY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['itemCategoryID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'ITEMCATEGORY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['itemCategoryID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'ITEMCATEGORY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['itemCategoryID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/itemcategories')->assertStatus(403);
        $this->postJson('/api/itemcategories', ['itemCategoryName' => 'Medicines'])->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\ItemCategoryMaster;
use App\Models\ItemMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ItemMasterTest extends TestCase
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
            'email' => 'itemadmin@demo.com',
            'user_name' => 'itemadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'itemrestricted@demo.com',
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

    public function test_items_require_authentication(): void
    {
        $this->getJson('/api/items')->assertStatus(401);
        $this->postJson('/api/items', ['itemName' => 'A4 Paper'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $item = ItemMaster::create(['itemName' => 'A4 Paper']);

        $this->assertSame($admin->id, (int) $item->createdUser);
        $this->assertSame($admin->id, (int) $item->modifiedUser);
        $this->assertNotNull($item->createdDateTime);
        $this->assertNotNull($item->modifiedDateTime);

        $item->update(['itemName' => 'A3 Paper']);

        $this->assertSame($admin->id, (int) $item->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $item->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/items', ['itemName' => 'A4 Paper'])
            ->assertStatus(201)
            ->assertJsonPath('item.createdUser', $admin->id)
            ->assertJsonPath('item.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $category = ItemCategoryMaster::create(['itemCategoryName' => 'STATIONARY']);

        $list = $this->getJson('/api/items')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/items', [
            'itemCategoryID' => $category->itemCategoryID,
            'itemName' => 'A4 Paper',
            'quantity' => 100,
            'rate' => 245.50,
            'status' => 1,
        ])
            ->assertStatus(201)
            ->assertJsonPath('item.itemName', 'A4 Paper')
            ->assertJsonPath('item.itemCategoryID', $category->itemCategoryID)
            ->assertJsonPath('item.status', 1)
            ->assertJsonPath('item.createdUser', $admin->id)
            ->assertJsonPath('item.modifiedUser', $admin->id)
            ->json('item');

        $this->assertSame(1, $create['version']);
        $this->assertSame('245.50', $create['rate']);

        $listRow = collect($this->getJson('/api/items')->assertOk()->json('data'))
            ->firstWhere('itemID', $create['itemID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);
        $this->assertSame('STATIONARY', $listRow['item_category']['itemCategoryName'] ?? null);

        $this->assertDatabaseHas('item_master', [
            'itemID' => $create['itemID'],
            'itemName' => 'A4 Paper',
            'itemCategoryID' => $category->itemCategoryID,
            'quantity' => 100,
            'rate' => 245.50,
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/items', ['itemName' => 'A4 Paper'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('itemName', $dupe['errors']);

        $invalid = $this->postJson('/api/items', ['itemName' => 'Paper@2026'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('itemName', $invalid['errors']);

        $badQuantity = $this->postJson('/api/items', [
            'itemName' => 'Gel Pen',
            'quantity' => -5,
        ])->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('quantity', $badQuantity['errors']);

        $this->getJson('/api/items/'.$create['itemID'])->assertOk();

        $update = $this->putJson('/api/items/'.$create['itemID'], [
            'itemCategoryID' => $category->itemCategoryID,
            'itemName' => 'A3 Paper',
            'quantity' => 50,
            'rate' => 300,
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('item.itemName', 'A3 Paper')
            ->assertJsonPath('item.quantity', 50)
            ->assertJsonPath('item.rate', '300.00')
            ->assertJsonPath('item.version', 2)
            ->json('item');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/items/'.$create['itemID'], [
            'itemCategoryID' => $category->itemCategoryID,
            'itemName' => 'Should Not Save',
            'quantity' => 50,
            'rate' => 300,
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('item.itemName', 'A3 Paper');

        $this->assertNotNull($stale['item']);

        $this->deleteJson('/api/items/'.$create['itemID'])->assertOk();

        $this->assertDatabaseHas('item_master', [
            'itemID' => $create['itemID'],
            'status' => ItemMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'ITEM_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['itemID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'ITEM_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['itemID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'ITEM_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['itemID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/items')->assertStatus(403);
        $this->postJson('/api/items', ['itemName' => 'A4 Paper'])->assertStatus(403);
    }
}

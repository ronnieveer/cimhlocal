<?php

namespace Tests\Feature;

use App\Models\CityMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CityMasterTest extends TestCase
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
            'email' => 'cityadmin@demo.com',
            'user_name' => 'cityadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'cityrestricted@demo.com',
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

    public function test_cities_require_authentication(): void
    {
        $this->getJson('/api/cities')->assertStatus(401);
        $this->postJson('/api/cities', ['cityName' => 'Delhi'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        // No login - direct model usage (tinker/importer/seed) path.
        $city = CityMaster::create(['cityName' => 'Pune']);

        $this->assertSame($admin->id, (int) $city->createdUser);
        $this->assertSame($admin->id, (int) $city->modifiedUser);
        $this->assertNotNull($city->createdDateTime);
        $this->assertNotNull($city->modifiedDateTime);

        // created fields survive a later edit untouched.
        $city->update(['cityName' => 'Pune City']);

        $this->assertSame($admin->id, (int) $city->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $city->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'cityadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->postJson('/api/cities', ['cityName' => 'Mumbai'])
            ->assertStatus(201)
            ->assertJsonPath('city.createdUser', $admin->id)
            ->assertJsonPath('city.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'cityadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $list = $this->getJson('/api/cities')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/cities', ['cityName' => 'Delhi', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('city.cityName', 'Delhi')
            ->assertJsonPath('city.status', 1)
            ->assertJsonPath('city.createdUser', $admin->id)
            ->assertJsonPath('city.modifiedUser', $admin->id)
            ->json('city');

        $this->assertSame(1, $create['version']);

        // The list response carries the resolved user name the frontend shows.
        $listRow = collect($this->getJson('/api/cities')->assertOk()->json('data'))
            ->firstWhere('cityID', $create['cityID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('city_master', [
            'cityID' => $create['cityID'],
            'cityName' => 'Delhi',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/cities', ['cityName' => 'Delhi'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('cityName', $dupe['errors']);

        $invalid = $this->postJson('/api/cities', ['cityName' => 'Delhi 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('cityName', $invalid['errors']);

        $this->getJson('/api/cities/'.$create['cityID'])->assertOk();

        $update = $this->putJson('/api/cities/'.$create['cityID'], [
            'cityName' => 'New Delhi',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('city.cityName', 'New Delhi')
            ->assertJsonPath('city.version', 2)
            ->json('city');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/cities/'.$create['cityID'], [
            'cityName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('city.cityName', 'New Delhi');

        $this->assertNotNull($stale['city']);

        $this->deleteJson('/api/cities/'.$create['cityID'])->assertOk();

        $this->assertDatabaseHas('city_master', [
            'cityID' => $create['cityID'],
            'status' => CityMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CITY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['cityID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CITY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['cityID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'CITY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['cityID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $this->restrictedUser();
        $this->postJson('/api/auth/login', [
            'login' => 'cityrestricted@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->getJson('/api/cities')->assertStatus(403);
        $this->postJson('/api/cities', ['cityName' => 'Delhi'])->assertStatus(403);
    }
}

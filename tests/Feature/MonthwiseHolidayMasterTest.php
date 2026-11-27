<?php

namespace Tests\Feature;

use App\Models\MonthwiseHolidayMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MonthwiseHolidayMasterTest extends TestCase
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
            'email' => 'holidayadmin@demo.com',
            'user_name' => 'holidayadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'holidayrestricted@demo.com',
            'user_name' => 'holidayrestricted',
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
            'occationName' => 'Diwali',
            'date' => '2026-11-08',
            'status' => 1,
        ], $overrides);
    }

    public function test_holidays_require_authentication(): void
    {
        $this->getJson('/api/holidays')->assertStatus(401);
        $this->postJson('/api/holidays', ['occationName' => 'Diwali'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $holiday = MonthwiseHolidayMaster::create(['occationName' => 'Diwali', 'date' => '2026-11-08']);

        $this->assertSame($admin->id, (int) $holiday->createdUser);
        $this->assertSame($admin->id, (int) $holiday->modifiedUser);
        $this->assertNotNull($holiday->createdDateTime);
        $this->assertNotNull($holiday->modifiedDateTime);

        $holiday->update(['occationName' => 'Holi']);

        $this->assertSame($admin->id, (int) $holiday->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $holiday->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/holidays', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('holiday.createdUser', $admin->id)
            ->assertJsonPath('holiday.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/holidays')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/holidays', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('holiday.occationName', 'Diwali')
            ->assertJsonPath('holiday.status', 1)
            ->assertJsonPath('holiday.createdUser', $admin->id)
            ->assertJsonPath('holiday.modifiedUser', $admin->id)
            ->json('holiday');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/holidays')->assertOk()->json('data'))
            ->firstWhere('holidayID', $create['holidayID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('monthwise_holiday_master', [
            'holidayID' => $create['holidayID'],
            'occationName' => 'Diwali',
            'status' => 1,
            'version' => 1,
        ]);

        $invalid = $this->postJson('/api/holidays', $this->payload(['occationName' => 'Diwali 123']))
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('occationName', $invalid['errors']);

        $this->getJson('/api/holidays/'.$create['holidayID'])->assertOk();

        $update = $this->putJson('/api/holidays/'.$create['holidayID'], $this->payload([
            'occationName' => 'Holi',
            'version' => $create['version'],
        ]))->assertOk()
            ->assertJsonPath('holiday.occationName', 'Holi')
            ->assertJsonPath('holiday.version', 2)
            ->json('holiday');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/holidays/'.$create['holidayID'], $this->payload([
            'occationName' => 'Should Not Save',
            'version' => $create['version'],
        ]))->assertStatus(409)
            ->assertJsonPath('holiday.occationName', 'Holi');

        $this->assertNotNull($stale['holiday']);

        $this->deleteJson('/api/holidays/'.$create['holidayID'])->assertOk();

        $this->assertDatabaseHas('monthwise_holiday_master', [
            'holidayID' => $create['holidayID'],
            'status' => MonthwiseHolidayMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MONTHWISE_HOLIDAY_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['holidayID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MONTHWISE_HOLIDAY_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['holidayID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'MONTHWISE_HOLIDAY_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['holidayID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/holidays')->assertStatus(403);
        $this->postJson('/api/holidays', $this->payload())->assertStatus(403);
    }
}

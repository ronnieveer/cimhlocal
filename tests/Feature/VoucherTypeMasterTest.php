<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\VoucherTypeMaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VoucherTypeMasterTest extends TestCase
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
            'email' => 'vtadmin@demo.com',
            'user_name' => 'vtadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'vtrestricted@demo.com',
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

    public function test_vouchertypes_require_authentication(): void
    {
        $this->getJson('/api/vouchertypes')->assertStatus(401);
        $this->postJson('/api/vouchertypes', ['voucherTypeName' => 'Journal'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $vouchertype = VoucherTypeMaster::create(['voucherTypeName' => 'Journal']);

        $this->assertSame($admin->id, (int) $vouchertype->createdUser);
        $this->assertSame($admin->id, (int) $vouchertype->modifiedUser);
        $this->assertNotNull($vouchertype->createdDateTime);
        $this->assertNotNull($vouchertype->modifiedDateTime);

        $vouchertype->update(['voucherTypeName' => 'Journal V2']);

        $this->assertSame($admin->id, (int) $vouchertype->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $vouchertype->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'vtadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->postJson('/api/vouchertypes', ['voucherTypeName' => 'Payment'])
            ->assertStatus(201)
            ->assertJsonPath('vouchertype.createdUser', $admin->id)
            ->assertJsonPath('vouchertype.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->postJson('/api/auth/login', [
            'login' => 'vtadmin@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $list = $this->getJson('/api/vouchertypes')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/vouchertypes', ['voucherTypeName' => 'Receipt', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('vouchertype.voucherTypeName', 'Receipt')
            ->assertJsonPath('vouchertype.status', 1)
            ->assertJsonPath('vouchertype.createdUser', $admin->id)
            ->assertJsonPath('vouchertype.modifiedUser', $admin->id)
            ->json('vouchertype');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/vouchertypes')->assertOk()->json('data'))
            ->firstWhere('voucherTypeID', $create['voucherTypeID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('voucher_type_master', [
            'voucherTypeID' => $create['voucherTypeID'],
            'voucherTypeName' => 'Receipt',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/vouchertypes', ['voucherTypeName' => 'Receipt'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('voucherTypeName', $dupe['errors']);

        $invalid = $this->postJson('/api/vouchertypes', ['voucherTypeName' => 'Receipt 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('voucherTypeName', $invalid['errors']);

        $this->getJson('/api/vouchertypes/'.$create['voucherTypeID'])->assertOk();

        $update = $this->putJson('/api/vouchertypes/'.$create['voucherTypeID'], [
            'voucherTypeName' => 'Receipt Copy',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('vouchertype.voucherTypeName', 'Receipt Copy')
            ->assertJsonPath('vouchertype.version', 2)
            ->json('vouchertype');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/vouchertypes/'.$create['voucherTypeID'], [
            'voucherTypeName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('vouchertype.voucherTypeName', 'Receipt Copy');

        $this->assertNotNull($stale['vouchertype']);

        $this->deleteJson('/api/vouchertypes/'.$create['voucherTypeID'])->assertOk();

        $this->assertDatabaseHas('voucher_type_master', [
            'voucherTypeID' => $create['voucherTypeID'],
            'status' => VoucherTypeMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VOUCHER_TYPE_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['voucherTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VOUCHER_TYPE_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['voucherTypeID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VOUCHER_TYPE_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['voucherTypeID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $this->restrictedUser();
        $this->postJson('/api/auth/login', [
            'login' => 'vtrestricted@demo.com',
            'password' => 'admin@123',
        ])->assertOk();

        $this->getJson('/api/vouchertypes')->assertStatus(403);
        $this->postJson('/api/vouchertypes', ['voucherTypeName' => 'Journal'])->assertStatus(403);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\VoucherParticularMaster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VoucherParticularMasterTest extends TestCase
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
            'email' => 'voucherparticularadmin@demo.com',
            'user_name' => 'voucherparticularadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'voucherparticularrestricted@demo.com',
            'user_name' => 'voucherparticularrestricted',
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

    public function test_voucher_particulars_require_authentication(): void
    {
        $this->getJson('/api/voucherparticulars')->assertStatus(401);
        $this->postJson('/api/voucherparticulars', ['voucherParticularName' => 'Lab Charges'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $voucherparticular = VoucherParticularMaster::create(['voucherParticularName' => 'Lab Charges']);

        $this->assertSame($admin->id, (int) $voucherparticular->createdUser);
        $this->assertSame($admin->id, (int) $voucherparticular->modifiedUser);
        $this->assertNotNull($voucherparticular->createdDateTime);
        $this->assertNotNull($voucherparticular->modifiedDateTime);

        $voucherparticular->update(['voucherParticularName' => 'Consultation']);

        $this->assertSame($admin->id, (int) $voucherparticular->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $voucherparticular->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/voucherparticulars', ['voucherParticularName' => 'Lab Charges'])
            ->assertStatus(201)
            ->assertJsonPath('voucherparticular.createdUser', $admin->id)
            ->assertJsonPath('voucherparticular.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/voucherparticulars')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/voucherparticulars', ['voucherParticularName' => 'Lab Charges', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('voucherparticular.voucherParticularName', 'Lab Charges')
            ->assertJsonPath('voucherparticular.status', 1)
            ->assertJsonPath('voucherparticular.createdUser', $admin->id)
            ->assertJsonPath('voucherparticular.modifiedUser', $admin->id)
            ->json('voucherparticular');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/voucherparticulars')->assertOk()->json('data'))
            ->firstWhere('voucherParticularID', $create['voucherParticularID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('voucher_particular_master', [
            'voucherParticularID' => $create['voucherParticularID'],
            'voucherParticularName' => 'Lab Charges',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/voucherparticulars', ['voucherParticularName' => 'Lab Charges'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('voucherParticularName', $dupe['errors']);

        $invalid = $this->postJson('/api/voucherparticulars', ['voucherParticularName' => 'Lab@123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('voucherParticularName', $invalid['errors']);

        $this->getJson('/api/voucherparticulars/'.$create['voucherParticularID'])->assertOk();

        $update = $this->putJson('/api/voucherparticulars/'.$create['voucherParticularID'], [
            'voucherParticularName' => 'Consultation',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('voucherparticular.voucherParticularName', 'Consultation')
            ->assertJsonPath('voucherparticular.version', 2)
            ->json('voucherparticular');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/voucherparticulars/'.$create['voucherParticularID'], [
            'voucherParticularName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('voucherparticular.voucherParticularName', 'Consultation');

        $this->assertNotNull($stale['voucherparticular']);

        $this->deleteJson('/api/voucherparticulars/'.$create['voucherParticularID'])->assertOk();

        $this->assertDatabaseHas('voucher_particular_master', [
            'voucherParticularID' => $create['voucherParticularID'],
            'status' => VoucherParticularMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VOUCHER_PARTICULAR_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['voucherParticularID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VOUCHER_PARTICULAR_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['voucherParticularID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'VOUCHER_PARTICULAR_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['voucherParticularID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/voucherparticulars')->assertStatus(403);
        $this->postJson('/api/voucherparticulars', ['voucherParticularName' => 'Lab Charges'])->assertStatus(403);
    }
}

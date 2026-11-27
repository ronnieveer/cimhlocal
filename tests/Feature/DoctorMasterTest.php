<?php

namespace Tests\Feature;

use App\Models\DoctorMaster;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DoctorMasterTest extends TestCase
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
            'email' => 'doctormasteradmin@demo.com',
            'user_name' => 'doctormasteradmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function restrictedUser(): User
    {
        return User::factory()->create([
            'name' => 'Restricted',
            'email' => 'doctormasterrestricted@demo.com',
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

    public function test_doctors_require_authentication(): void
    {
        $this->getJson('/api/doctors')->assertStatus(401);
        $this->postJson('/api/doctors', ['doctorName' => 'Father'])->assertStatus(401);
    }

    public function test_audit_fields_default_to_admin_when_no_user_is_logged_in(): void
    {
        $admin = $this->adminUser();

        $doctor = DoctorMaster::create(['doctorName' => 'Father']);

        $this->assertSame($admin->id, (int) $doctor->createdUser);
        $this->assertSame($admin->id, (int) $doctor->modifiedUser);
        $this->assertNotNull($doctor->createdDateTime);
        $this->assertNotNull($doctor->modifiedDateTime);

        $doctor->update(['doctorName' => 'Guardian']);

        $this->assertSame($admin->id, (int) $doctor->fresh()->createdUser);
        $this->assertSame($admin->id, (int) $doctor->fresh()->modifiedUser);
    }

    public function test_store_stamps_the_logged_in_user(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $this->postJson('/api/doctors', ['doctorName' => 'Father'])
            ->assertStatus(201)
            ->assertJsonPath('doctor.createdUser', $admin->id)
            ->assertJsonPath('doctor.modifiedUser', $admin->id);
    }

    public function test_full_crud_lifecycle_for_admin(): void
    {
        $admin = $this->adminUser();
        $this->login($admin);

        $list = $this->getJson('/api/doctors')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['mode', 'total', 'has_more', 'next_cursor', 'query_id']])
            ->json();

        $this->assertSame('local', $list['meta']['mode']);

        $create = $this->postJson('/api/doctors', ['doctorName' => 'Father', 'status' => 1])
            ->assertStatus(201)
            ->assertJsonPath('doctor.doctorName', 'Father')
            ->assertJsonPath('doctor.status', 1)
            ->assertJsonPath('doctor.createdUser', $admin->id)
            ->assertJsonPath('doctor.modifiedUser', $admin->id)
            ->json('doctor');

        $this->assertSame(1, $create['version']);

        $listRow = collect($this->getJson('/api/doctors')->assertOk()->json('data'))
            ->firstWhere('doctorID', $create['doctorID']);
        $this->assertSame($admin->user_name, $listRow['modified_by']['user_name'] ?? null);

        $this->assertDatabaseHas('doctor_master', [
            'doctorID' => $create['doctorID'],
            'doctorName' => 'Father',
            'status' => 1,
            'version' => 1,
        ]);

        $dupe = $this->postJson('/api/doctors', ['doctorName' => 'Father'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('doctorName', $dupe['errors']);

        $invalid = $this->postJson('/api/doctors', ['doctorName' => 'Father 123'])
            ->assertStatus(422)
            ->json();

        $this->assertArrayHasKey('doctorName', $invalid['errors']);

        $this->getJson('/api/doctors/'.$create['doctorID'])->assertOk();

        $update = $this->putJson('/api/doctors/'.$create['doctorID'], [
            'doctorName' => 'Guardian',
            'status' => 1,
            'version' => $create['version'],
        ])->assertOk()
            ->assertJsonPath('doctor.doctorName', 'Guardian')
            ->assertJsonPath('doctor.version', 2)
            ->json('doctor');

        $this->assertSame(2, $update['version']);

        $stale = $this->putJson('/api/doctors/'.$create['doctorID'], [
            'doctorName' => 'Should Not Save',
            'status' => 1,
            'version' => $create['version'],
        ])->assertStatus(409)
            ->assertJsonPath('doctor.doctorName', 'Guardian');

        $this->assertNotNull($stale['doctor']);

        $this->deleteJson('/api/doctors/'.$create['doctorID'])->assertOk();

        $this->assertDatabaseHas('doctor_master', [
            'doctorID' => $create['doctorID'],
            'status' => DoctorMaster::STATUS_INACTIVE,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DOCTOR_MASTER',
            'action' => 'CREATE',
            'entity_id' => $create['doctorID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DOCTOR_MASTER',
            'action' => 'UPDATE',
            'entity_id' => $create['doctorID'],
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'module' => 'DOCTOR_MASTER',
            'action' => 'DELETE',
            'entity_id' => $create['doctorID'],
        ]);
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = $this->restrictedUser();
        $this->login($restricted);

        $this->getJson('/api/doctors')->assertStatus(403);
        $this->postJson('/api/doctors', ['doctorName' => 'Father'])->assertStatus(403);
    }
}

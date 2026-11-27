<?php

namespace Tests\Feature;

use App\Models\Form;
use App\Models\FormButton;
use App\Models\FormButtonAllocation;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Models\User;
use Database\Seeders\AclSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            FormButtonSeeder::class,
            RoleSeeder::class,
            CenterSeeder::class,
            AclSeeder::class,
        ]);
    }

    private function user(string $email, string $roleName): User
    {
        $role = Role::query()->where('userRoleName', $roleName)->firstOrFail();

        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('secret123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function loginAs(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'secret123',
        ])->assertOk();
    }

    private function admin(): User
    {
        return $this->user('admin@demo.com', 'Admin');
    }

    private function allocationIds(string $formName, array $buttonIds): array
    {
        $form = Form::query()->where('formName', $formName)->firstOrFail();

        return FormButtonAllocation::query()
            ->where('formID', $form->formID)
            ->whereIn('formButtonID', $buttonIds)
            ->orderBy('formButtonID')
            ->pluck('formButtonAllocationID')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function test_permissions_endpoint_returns_form_button_definition(): void
    {
        $this->loginAs($this->admin());

        $response = $this->getJson('/api/roles/permissions')->assertOk()->json();

        $this->assertNotEmpty($response['forms']);
        $this->assertNotEmpty($response['allocations']);
        $this->assertCount(FormButton::query()->where('status', 1)->count(), $response['buttons']);
        // The definition only exposes active allocations.
        $this->assertSame(
            FormButtonAllocation::query()->where('status', 1)->count(),
            count($response['allocations']),
        );
    }

    public function test_matrix_endpoint_includes_buttons(): void
    {
        $this->loginAs($this->admin());

        $role = Role::query()->where('userRoleName', 'Doctor')->firstOrFail();

        $response = $this->getJson('/api/roles/'.$role->userRoleID.'/matrix')->assertOk()->json();

        $this->assertArrayHasKey('buttons', $response);
        $this->assertArrayHasKey('forms', $response);
        $this->assertArrayHasKey('allocations', $response);
        $this->assertArrayHasKey('checked', $response);
    }

    public function test_store_creates_role_with_permissions_in_one_request(): void
    {
        $this->loginAs($this->admin());

        $allocationIds = array_merge(
            $this->allocationIds('acl-roles', [1, 3]),
            $this->allocationIds('acl-users', [1]),
        );

        $this->postJson('/api/roles', [
            'userRoleName' => 'Receptionist',
            'ISDefault' => 'N',
            'status' => 1,
            'allocations' => $allocationIds,
        ])->assertStatus(201)->assertJsonPath('role.userRoleName', 'Receptionist');

        $role = Role::query()->where('userRoleName', 'Receptionist')->firstOrFail();

        $this->assertSame(
            count($allocationIds),
            RoleAllocation::query()->where('userRoleID', $role->userRoleID)->count(),
        );
    }

    public function test_update_replaces_permissions(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/roles', ['userRoleName' => 'Receptionist'])->assertStatus(201);
        $role = Role::query()->where('userRoleName', 'Receptionist')->firstOrFail();

        $first = $this->allocationIds('acl-roles', [1, 2, 3]);
        $this->putJson('/api/roles/'.$role->userRoleID, [
            'userRoleName' => 'Receptionist',
            'ISDefault' => 'N',
            'status' => 1,
            'allocations' => $first,
        ])->assertOk();

        $this->assertSame(3, RoleAllocation::query()->where('userRoleID', $role->userRoleID)->count());

        $second = $this->allocationIds('acl-users', [1]);
        $this->putJson('/api/roles/'.$role->userRoleID, [
            'userRoleName' => 'Receptionist',
            'ISDefault' => 'N',
            'status' => 1,
            'allocations' => $second,
        ])->assertOk();

        $remaining = RoleAllocation::query()->where('userRoleID', $role->userRoleID)->pluck('formButtonAllocationID')->all();
        $this->assertSame($second, array_map('intval', $remaining));
    }

    public function test_update_without_allocations_keeps_existing_grants(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/roles', ['userRoleName' => 'Receptionist'])->assertStatus(201);
        $role = Role::query()->where('userRoleName', 'Receptionist')->firstOrFail();

        $grants = $this->allocationIds('acl-roles', [1, 3]);
        $this->putJson('/api/roles/'.$role->userRoleID, [
            'userRoleName' => 'Receptionist',
            'ISDefault' => 'N',
            'status' => 1,
            'allocations' => $grants,
        ])->assertOk();

        // A plain rename must not wipe the matrix.
        $this->putJson('/api/roles/'.$role->userRoleID, [
            'userRoleName' => 'Front Desk',
            'ISDefault' => 'N',
            'status' => 1,
        ])->assertOk();

        $this->assertSame(2, RoleAllocation::query()->where('userRoleID', $role->userRoleID)->count());
    }

    public function test_default_role_ignores_allocations_and_keeps_its_matrix_immutable(): void
    {
        $this->loginAs($this->admin());

        $adminRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();
        $before = RoleAllocation::query()->where('userRoleID', $adminRole->userRoleID)->count();

        $this->putJson('/api/roles/'.$adminRole->userRoleID, [
            'userRoleName' => $adminRole->userRoleName,
            'ISDefault' => 'Y',
            'status' => 1,
            'allocations' => $this->allocationIds('acl-roles', [1]),
        ])->assertOk();

        // The default role has full access; the submitted matrix is ignored,
        // leaving its (informational) grants exactly as they were.
        $this->assertSame($before, RoleAllocation::query()->where('userRoleID', $adminRole->userRoleID)->count());

        // The dedicated matrix endpoint remains blocked for the default role.
        $this->postJson('/api/roles/'.$adminRole->userRoleID.'/matrix', ['allocations' => []])
            ->assertStatus(422);
    }

    public function test_store_rejects_unknown_allocation(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/roles', [
            'userRoleName' => 'Receptionist',
            'allocations' => [999999],
        ])->assertStatus(422)->assertJsonValidationErrors('allocations.0');
    }

    public function test_user_without_permission_is_rejected(): void
    {
        $restricted = User::factory()->create([
            'email' => 'restricted@demo.com',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'role_id' => null,
        ]);
        $this->loginAs($restricted);

        $this->getJson('/api/roles/permissions')->assertStatus(403);
        $this->postJson('/api/roles', ['userRoleName' => 'Receptionist'])->assertStatus(403);
    }
}

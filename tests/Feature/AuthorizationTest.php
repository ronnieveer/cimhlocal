<?php

namespace Tests\Feature;

use App\Models\Center;
use App\Models\Form;
use App\Models\FormButton;
use App\Models\FormButtonAllocation;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\AclSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationTest extends TestCase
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

    private function doctor(): User
    {
        $doctor = $this->user('doctor@demo.com', 'Doctor');

        // Mirror the DemoUserSeeder grants so tests do not depend on it.
        $grants = [
            ['dashboards-crm', [1, 3]],
            ['acl-users', [1, 3]],
            ['acl-roles', [1, 2, 3]],
        ];

        $role = $doctor->role;
        foreach ($grants as [$formName, $buttons]) {
            foreach ($buttons as $buttonId) {
                $allocation = FormButtonAllocation::query()
                    ->whereHas('form', fn ($q) => $q->where('formName', $formName))
                    ->where('formButtonID', $buttonId)
                    ->first();

                if ($allocation !== null) {
                    RoleAllocation::firstOrCreate(
                        ['userRoleID' => $role->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                        ['status' => 1],
                    );
                }
            }
        }

        return $doctor;
    }

    public function test_admin_login_returns_menu_tree_and_manage_rules(): void
    {
        $this->loginAs($this->admin());

        $response = $this->getJson('/api/auth/me')->assertOk();

        $data = $response->json();
        // Every top-level group and every seeded menu is visible to the admin
        $this->assertSame(Menu::query()->whereNull('parentMenuID')->count(), count($data['menus']));
        $this->assertSame([['action' => 'manage', 'subject' => 'all']], $data['userAbilityRules']);

        // Total menu count across the nested tree equals the seeded menus.
        $this->assertSame(Menu::query()->count(), $this->countTree($data['menus']));
    }

    public function test_admin_can_read_all_masters(): void
    {
        $this->loginAs($this->admin());

        $this->getJson('/api/roles')->assertOk()->assertJsonCount(2, 'roles');
        $this->getJson('/api/users')->assertOk();
        $this->getJson('/api/menus')->assertOk()->assertJsonCount(Menu::query()->where('status', 1)->count(), 'menus');
        $this->getJson('/api/forms')->assertOk()->assertJsonCount(Form::query()->where('status', 1)->count(), 'forms');
        $this->getJson('/api/buttons')->assertOk()->assertJsonCount(FormButton::query()->where('status', 1)->count(), 'buttons');
        $this->getJson('/api/centers/list')->assertOk()->assertJsonCount(5, 'centers');
    }

    public function test_admin_can_create_role_and_edit_matrix(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/roles', ['userRoleName' => 'Nurse'])
            ->assertStatus(201)
            ->assertJsonPath('role.userRoleName', 'Nurse');

        $role = Role::query()->where('userRoleName', 'Nurse')->firstOrFail();
        $matrix = $this->getJson('/api/roles/'.$role->userRoleID.'/matrix')->assertOk()->json();

        // A brand new role has no grants yet; pick 10 allocations from the list.
        $keep = array_slice(array_column($matrix['allocations'], 'formButtonAllocationID'), 0, 10);
        $this->postJson('/api/roles/'.$role->userRoleID.'/matrix', ['allocations' => $keep])
            ->assertOk();

        $this->assertSame(10, RoleAllocation::query()->where('userRoleID', $role->userRoleID)->count());
    }

    public function test_default_role_matrix_cannot_be_edited(): void
    {
        $this->loginAs($this->admin());

        $adminRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();

        $this->postJson('/api/roles/'.$adminRole->userRoleID.'/matrix', ['allocations' => []])
            ->assertStatus(422)
            ->assertJson(['message' => 'The default role has full access and its matrix cannot be edited.']);
    }

    public function test_default_role_cannot_be_deleted(): void
    {
        $this->loginAs($this->admin());

        $adminRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();

        $this->deleteJson('/api/roles/'.$adminRole->userRoleID)
            ->assertStatus(422);
    }

    public function test_copy_role_copies_grants(): void
    {
        $this->loginAs($this->admin());

        $this->postJson('/api/roles', ['userRoleName' => 'Nurse'])->assertStatus(201);

        $adminRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();
        $nurseRole = Role::query()->where('userRoleName', 'Nurse')->firstOrFail();

        $this->postJson('/api/roles/'.$nurseRole->userRoleID.'/copy', ['fromRoleID' => $adminRole->userRoleID])
            ->assertOk();

        $this->assertSame(
            RoleAllocation::query()->where('userRoleID', $adminRole->userRoleID)->count(),
            RoleAllocation::query()->where('userRoleID', $nurseRole->userRoleID)->count(),
        );
    }

    public function test_doctor_can_read_but_not_write_users(): void
    {
        $this->loginAs($this->doctor());

        $this->getJson('/api/users')->assertOk();
        $this->postJson('/api/users', [
            'name' => 'Nurse',
            'email' => 'nurse@demo.com',
            'password' => 'secret123',
            'role_id' => 2,
        ])->assertStatus(403);
    }

    public function test_doctor_can_create_roles_but_not_update_them(): void
    {
        $this->loginAs($this->doctor());

        $this->postJson('/api/roles', ['userRoleName' => 'Nurse'])->assertStatus(201);
        $nurseRole = Role::query()->where('userRoleName', 'Nurse')->firstOrFail();

        $this->putJson('/api/roles/'.$nurseRole->userRoleID, ['userRoleName' => 'Senior Nurse'])
            ->assertStatus(403);
    }

    public function test_doctor_permission_service_rules(): void
    {
        $doctor = $this->doctor();

        $rules = app(PermissionService::class)->forUser($doctor)['rules'];

        $this->assertContains(['action' => 'read', 'subject' => 'acl-roles'], $rules);
        $this->assertContains(['action' => 'create', 'subject' => 'acl-roles'], $rules);
        $this->assertContains(['action' => 'read', 'subject' => 'acl-users'], $rules);
        $this->assertNotContains(['action' => 'create', 'subject' => 'acl-users'], $rules);
        $this->assertNotContains(['action' => 'manage', 'subject' => 'all'], $rules);
    }

    public function test_doctor_can_service_respects_buttons(): void
    {
        $doctor = $this->doctor();
        $service = app(PermissionService::class);

        $this->assertTrue($service->can($doctor, 'read', 'acl-users'));
        $this->assertFalse($service->can($doctor, 'create', 'acl-users'));
        $this->assertTrue($service->can($doctor, 'create', 'acl-roles'));
        $this->assertFalse($service->can($doctor, 'delete', 'acl-roles'));
        $this->assertTrue($service->can($doctor, 'read', 'dashboards-crm'));
        $this->assertFalse($service->can($doctor, 'read', 'acl-menus'));
    }

    public function test_export_is_admin_only_even_with_the_export_button_allocated(): void
    {
        $doctor = $this->doctor();
        $exportButtonId = array_search('export', PermissionService::ACTION_BY_BUTTON, true);

        $form = Form::query()->where('formName', 'acl-users')->firstOrFail();
        $allocation = FormButtonAllocation::firstOrCreate(
            ['formID' => $form->formID, 'formButtonID' => $exportButtonId],
            ['status' => 1],
        );

        RoleAllocation::firstOrCreate(
            ['userRoleID' => $doctor->role_id, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
            ['status' => 1],
        );

        $service = app(PermissionService::class);
        $rules = $service->forUser($doctor)['rules'];

        $this->assertNotContains(['action' => 'export', 'subject' => 'acl-users'], $rules);
        $this->assertFalse($service->can($doctor, 'export', 'acl-users'));
        $this->assertTrue($service->can($doctor, 'read', 'acl-users'));
        $this->assertTrue($service->can($this->admin(), 'export', 'acl-users'));
    }

    public function test_doctor_gets_filtered_menu_tree(): void
    {
        $this->loginAs($this->doctor());

        $response = $this->getJson('/api/auth/me')->assertOk();

        $menus = $response->json('menus');
        $this->assertCount(2, $menus); // Dashboards group + Access Control group

        // Doctor should not see the Menus/Forms/Buttons master screens.
        $flat = $this->flattenNames($menus);
        $this->assertNotContains('Menus', $flat);
        $this->assertNotContains('Forms', $flat);
        $this->assertNotContains('Buttons', $flat);
        $this->assertContains('Users', $flat);
        $this->assertContains('CRM', $flat);
    }

    /**
     * Actor with FULL acl-roles + acl-users permissions but who is not an
     * admin: the default (admin) role must stay invisible and untouchable.
     */
    private function rolesManager(): User
    {
        $manager = $this->user('roles-manager@demo.com', 'Doctor');

        foreach (['acl-users', 'acl-roles'] as $formName) {
            $form = Form::query()->where('formName', $formName)->firstOrFail();

            FormButtonAllocation::query()
                ->where('formID', $form->formID)
                ->whereIn('formButtonID', [1, 2, 3, 4, 5])
                ->each(fn ($allocation) => RoleAllocation::firstOrCreate(
                    ['userRoleID' => $manager->role_id, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                    ['status' => 1],
                ));
        }

        return $manager;
    }

    public function test_admin_role_is_hidden_from_non_admin_role_managers(): void
    {
        $adminRoleID = $this->defaultRole();
        $this->loginAs($this->rolesManager());

        // Role list never contains the admin role...
        $roles = $this->getJson('/api/roles')->assertOk()->json('roles');
        $this->assertNotEmpty($roles);
        $this->assertNotContains($adminRoleID, array_column($roles, 'userRoleID'));

        // ...and its matrix cannot be inspected, edited or used as copy source
        $this->getJson('/api/roles/'.$adminRoleID.'/matrix')->assertStatus(403);
        $this->postJson('/api/roles/'.$adminRoleID.'/matrix', ['allocations' => []])->assertStatus(403);

        $this->postJson('/api/roles', ['userRoleName' => 'Temp Role'])->assertStatus(201);
        $tempRole = Role::query()->where('userRoleName', 'Temp Role')->firstOrFail();

        $this->putJson('/api/roles/'.$adminRoleID, ['userRoleName' => 'Hacked'])->assertStatus(403);
        $this->deleteJson('/api/roles/'.$adminRoleID)->assertStatus(403);
        $this->postJson('/api/roles/'.$tempRole->userRoleID.'/copy', ['fromRoleID' => $adminRoleID])
            ->assertStatus(403);

        // A non-admin cannot mint another default role either
        $this->postJson('/api/roles', ['userRoleName' => 'Fake Admin', 'ISDefault' => 'Y'])
            ->assertStatus(403);
    }

    public function test_admin_accounts_are_hidden_and_protected_from_non_admins(): void
    {
        $adminRoleID = $this->defaultRole();
        $adminUser = $this->admin(); // holds the admin role

        $this->loginAs($this->rolesManager());

        // User list hides every account holding the admin role
        $users = $this->getJson('/api/users')->assertOk()->json('users');
        $this->assertNotEmpty($users);
        $this->assertNotContains($adminUser->id, array_column($users, 'id'));

        // The admin account itself is untouchable
        $this->putJson('/api/users/'.$adminUser->id, ['name' => 'Hacked'])->assertStatus(403);
        $this->postJson('/api/users/'.$adminUser->id.'/status', ['status' => 0])->assertStatus(403);

        // Granting the admin role to a new or existing user is rejected
        $this->postJson('/api/users', [
            'name' => 'Escalated',
            'email' => 'escalated@demo.com',
            'password' => 'secret123',
            'role_id' => $adminRoleID,
        ])->assertStatus(422)->assertJsonValidationErrors('role_id');

        $victim = $this->user('victim@demo.com', 'Doctor');
        $this->putJson('/api/users/'.$victim->id, ['role_id' => $adminRoleID])
            ->assertStatus(422)
            ->assertJsonValidationErrors('role_id');
        $this->assertSame($victim->fresh()->role_id, $victim->role_id);
    }

    public function test_admin_still_sees_and_manages_everything(): void
    {
        $adminRoleID = $this->defaultRole();
        $this->loginAs($this->admin());

        // Admin sees all roles including its own
        $roles = $this->getJson('/api/roles')->assertOk()->json('roles');
        $this->assertContains($adminRoleID, array_column($roles, 'userRoleID'));

        // Admin can grant its own role to a new user
        $this->postJson('/api/users', [
            'name' => 'Second Admin',
            'email' => 'second-admin@demo.com',
            'password' => 'secret123',
            'role_id' => $adminRoleID,
        ])->assertStatus(201);
    }

    public function test_admin_role_holders_and_demo_user_cannot_be_deactivated(): void
    {
        $this->loginAs($this->admin());

        // Any holder of the admin role - even by the admin themselves
        $secondAdmin = $this->user('admin2@demo.com', 'Admin');
        $this->postJson("/api/users/{$secondAdmin->id}/status", ['status' => 0])
            ->assertStatus(403);
        $this->assertSame(1, $secondAdmin->fresh()->status);

        // The demo (doctor) account via the toggle endpoint...
        $doctor = $this->user('doctor@demo.com', 'Doctor');
        $this->postJson("/api/users/{$doctor->id}/status", ['status' => 0])
            ->assertStatus(403);
        $this->assertSame(1, $doctor->fresh()->status);

        // ...and via the full update endpoint
        $this->putJson("/api/users/{$doctor->id}", [
            'name' => 'Demo Doctor',
            'email' => 'doctor@demo.com',
            'password' => 'secret123',
            'status' => 0,
        ])->assertStatus(403);
        $this->assertSame(1, $doctor->fresh()->status);

        // Regular accounts can still be deactivated
        $plain = $this->user('plain@demo.com', 'Doctor');
        $this->postJson("/api/users/{$plain->id}/status", ['status' => 0])->assertOk();
        $this->assertSame(0, $plain->fresh()->status);
    }

    public function test_main_center_is_enforced_and_auto_grants_access(): void
    {
        $this->loginAs($this->admin());

        $centerIds = Center::query()->where('status', 1)
            ->orderBy('centerID')->limit(3)->pluck('centerID')->all();

        // Creating a user: first selected center becomes the main center
        $created = $this->postJson('/api/users', [
            'name' => 'Centered User',
            'email' => 'centered@demo.com',
            'password' => 'secret123',
            'center_ids' => [$centerIds[0], $centerIds[1]],
        ])->assertStatus(201)->json('user');

        $this->assertSame($centerIds[0], $created['main_center_id']);

        // Choosing a main center NOT in the access list auto-grants access
        $updated = $this->putJson("/api/users/{$created['id']}", [
            'name' => 'Centered User',
            'email' => 'centered@demo.com',
            'center_ids' => [$centerIds[0], $centerIds[1]],
            'main_center_id' => $centerIds[2],
        ])->assertOk()->json('user');

        $this->assertSame($centerIds[2], $updated['main_center_id']);
        $this->assertContains($centerIds[2], $updated['center_ids']);
        $this->assertCount(3, $updated['center_ids']);

        // Removing centers down to none clears the main center
        $cleared = $this->putJson("/api/users/{$created['id']}", [
            'name' => 'Centered User',
            'email' => 'centered@demo.com',
            'center_ids' => [],
            'main_center_id' => null,
        ])->assertOk()->json('user');

        $this->assertNull($cleared['main_center_id']);
        $this->assertSame([], $cleared['center_ids']);
    }

    public function test_guest_cannot_access_masters(): void
    {
        $this->getJson('/api/roles')->assertStatus(401);
        $this->getJson('/api/users')->assertStatus(401);
    }

    public function test_inactive_user_cannot_access_masters(): void
    {
        $admin = $this->admin();
        $admin->update(['status' => 0]);

        $this->postJson('/api/auth/login', [
            'login' => 'admin@demo.com',
            'password' => 'secret123',
        ])->assertStatus(401);
    }

    public function test_disabled_parent_hides_its_entire_subtree_for_admin(): void
    {
        $dashboards = Menu::query()->where('menuName', 'Dashboards')->firstOrFail();
        $children = Menu::query()
            ->where('parentMenuID', $dashboards->menuID)
            ->pluck('menuID')
            ->map(fn ($id) => (int) $id)
            ->all();
        $this->assertNotEmpty($children);

        $admin = $this->admin();
        $admin->update(['role_id' => $this->defaultRole()]);

        $this->loginAs($admin);

        $ids = $this->collectMenuIds($this->getJson('/api/auth/me')->assertOk()->json('menus'));
        $this->assertContains((int) $dashboards->menuID, $ids, 'Group visible while enabled');
        foreach ($children as $childId) {
            $this->assertContains($childId, $ids, "Child $childId visible while parent enabled");
        }

        Menu::query()->where('menuID', $dashboards->menuID)->update(['status' => 0]);

        $ids = $this->collectMenuIds($this->getJson('/api/auth/me')->assertOk()->json('menus'));
        $this->assertNotContains((int) $dashboards->menuID, $ids);
        foreach ($children as $childId) {
            $this->assertNotContains($childId, $ids, "Child $childId hidden when parent disabled");
        }

        Menu::query()->where('menuID', $dashboards->menuID)->update(['status' => 1]);
    }

    private function defaultRole(): int
    {
        return (int) Role::query()->where('ISDefault', 'Y')->value('userRoleID');
    }

    private function collectMenuIds(array $nodes): array
    {
        $ids = [];
        foreach ($nodes as $node) {
            $ids[] = (int) $node['menuID'];
            if (! empty($node['children'])) {
                $ids = array_merge($ids, $this->collectMenuIds($node['children']));
            }
        }

        return $ids;
    }

    private function countTree(array $nodes): int
    {
        $count = count($nodes);
        foreach ($nodes as $node) {
            if (! empty($node['children']) && isset($node['children'][0]['menuName'])) {
                $count += $this->countTree($node['children']);
            }
        }

        return $count;
    }

    private function flattenNames(array $nodes): array
    {
        $names = [];
        foreach ($nodes as $node) {
            if (isset($node['menuName'])) {
                $names[] = $node['menuName'];
            }
            if (! empty($node['children']) && isset($node['children'][0]['menuName'])) {
                $names = array_merge($names, $this->flattenNames($node['children']));
            }
        }

        return $names;
    }
}

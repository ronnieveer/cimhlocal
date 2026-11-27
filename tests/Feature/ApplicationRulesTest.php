<?php

namespace Tests\Feature;

use App\Models\ApplicationRule;
use App\Models\Form;
use App\Models\FormButtonAllocation;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleAllocation;
use App\Models\User;
use Database\Seeders\AclSeeder;
use Database\Seeders\ApplicationRulesSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * @see ApplicationRuleController
 */
class ApplicationRulesTest extends TestCase
{
    use RefreshDatabase;

    private const SUBJECT = 'application-rules';

    /**
     * The button rows are seeded, not hand-made: PermissionService::ACTION_BY_BUTTON
     * maps the literal ids 1..7 onto read/create/update/delete, so a grant only
     * produces an ability when those exact ids exist.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([FormButtonSeeder::class]);
    }

    private function adminUser(): User
    {
        $role = Role::create([
            'userRoleName' => 'Super Admin',
            'ISDefault' => 'Y',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);

        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'rulesadmin@demo.com',
            'user_name' => 'rulesadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    /**
     * A non-admin role that HAS been granted the application-rules buttons, so
     * the tests prove the controller's own enforceAdmin() check holds and not
     * just the middleware.
     */
    private function nonAdminUserWithGrant(): User
    {
        $role = Role::create([
            'userRoleName' => 'Rules Clerk',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);

        $this->grant($role, [1, 2, 4, 5]);

        return User::factory()->create([
            'name' => 'Rules Clerk',
            'email' => 'rulesclerk@demo.com',
            'user_name' => 'rulesclerk',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    /** A non-admin role granted read on some OTHER page only. */
    private function userWithOnlyReadOnPage(): User
    {
        $role = Role::create([
            'userRoleName' => 'Employee Clerk',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);

        $this->grant($role, [1], 'salary-emp-details');

        return User::factory()->create([
            'name' => 'Employee Clerk',
            'email' => 'employeeclerk@demo.com',
            'user_name' => 'employeeclerk',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    /**
     * @param  array<int, int>  $buttonIds
     */
    private function grant(Role $role, array $buttonIds, string $formName = self::SUBJECT): void
    {
        $menu = Menu::query()->firstOrCreate(
            ['menuName' => $formName],
            ['iconClass' => 'tabler-info-circle', 'hrefAction' => $formName, 'status' => 1],
        );

        $form = Form::query()->firstOrCreate(
            ['formName' => $formName],
            ['menuID' => $menu->menuID, 'status' => 1],
        );

        foreach ($buttonIds as $buttonId) {
            $allocation = FormButtonAllocation::firstOrCreate(
                ['formID' => $form->formID, 'formButtonID' => $buttonId],
                ['status' => 1],
            );

            RoleAllocation::firstOrCreate(
                ['userRoleID' => $role->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                ['status' => 1],
            );
        }
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    private function rulePayload(array $overrides = []): array
    {
        return array_merge([
            'ruleTitle' => 'Contract renewal rules',
            'pageKey' => 'salary-emp-details',
            'tabKey' => 'work',
            'ruleContent' => "Renewal must be filed before the end date.\nNo backdated contracts.",
            'status' => 1,
        ], $overrides);
    }

    private function createRule(array $overrides = []): ApplicationRule
    {
        return ApplicationRule::query()->create($this->rulePayload($overrides) + [
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);
    }

    // -----------------------------------------------------------------------
    // Authentication / authorization
    // -----------------------------------------------------------------------

    public function test_application_rules_requires_authentication(): void
    {
        $this->getJson('/api/application-rules')->assertStatus(401);
        $this->postJson('/api/application-rules', $this->rulePayload())->assertStatus(401);
        $this->getJson('/api/application-rules/page?pageKey=salary-emp-details')->assertStatus(401);
    }

    public function test_user_without_the_grant_cannot_manage_rules(): void
    {
        $role = Role::create([
            'userRoleName' => 'No Access',
            'ISDefault' => 'N',
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
        ]);

        $user = User::factory()->create([
            'email' => 'noaccess@demo.com',
            'user_name' => 'noaccess',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);

        $this->login($user);

        $this->getJson('/api/application-rules')->assertStatus(403);
        $this->postJson('/api/application-rules', $this->rulePayload())->assertStatus(403);
    }

    /**
     * Even a non-admin who somehow holds every application-rules button is
     * refused by the controller's own isAdmin() check.
     */
    public function test_non_admin_with_the_grant_is_still_refused(): void
    {
        $this->login($this->nonAdminUserWithGrant());

        $this->getJson('/api/application-rules')->assertStatus(403);
        $this->postJson('/api/application-rules', $this->rulePayload())->assertStatus(403);

        $rule = $this->createRule();

        $this->putJson('/api/application-rules/'.$rule->ruleID, $this->rulePayload())->assertStatus(403);
        $this->deleteJson('/api/application-rules/'.$rule->ruleID)->assertStatus(403);

        $this->assertDatabaseHas('application_rules', ['ruleID' => $rule->ruleID, 'ruleTitle' => 'Contract renewal rules']);
    }

    // -----------------------------------------------------------------------
    // Admin CRUD
    // -----------------------------------------------------------------------

    public function test_admin_lists_rules(): void
    {
        $this->login($this->adminUser());

        $this->createRule(['ruleTitle' => 'Alpha rule']);
        $this->createRule(['ruleTitle' => 'Beta rule', 'tabKey' => 'personal']);

        $response = $this->getJson('/api/application-rules')->assertOk();

        $titles = array_column($response->json('data'), 'ruleTitle');

        $this->assertContains('Alpha rule', $titles);
        $this->assertContains('Beta rule', $titles);
    }

    /**
     * The list page sends status=1 by default and sorts by ruleTitle, which is the
     * exact query a freshly saved (status 1) rule has to survive to appear in the
     * table. Also covers the "All" case, where the empty status is dropped from
     * the query entirely and must not be coerced into a filter.
     */
    public function test_list_returns_saved_rules_for_the_pages_default_query(): void
    {
        $this->login($this->adminUser());

        $this->createRule(['ruleTitle' => 'Zebra rule']);
        $this->createRule(['ruleTitle' => 'Inactive rule', 'status' => ApplicationRule::STATUS_INACTIVE]);

        // Default: Active only, sorted by ruleTitle asc.
        $rows = $this->getJson('/api/application-rules?status=1&sort_column=ruleTitle&sort_direction=asc')
            ->assertOk()
            ->json('data');

        $titles = array_column($rows, 'ruleTitle');

        $this->assertSame(['Zebra rule'], $titles);

        // "All" sends an empty status, which normalizeParams strips - an
        // unfiltered call must return both rows, not be read as status=0.
        $all = array_column(
            $this->getJson('/api/application-rules?sort_column=ruleTitle&sort_direction=asc')
                ->assertOk()
                ->json('data'),
            'ruleTitle',
        );

        $this->assertEqualsCanonicalizing(['Zebra rule', 'Inactive rule'], $all);

        // Inactive only.
        $inactive = array_column(
            $this->getJson('/api/application-rules?status=0')->assertOk()->json('data'),
            'ruleTitle',
        );

        $this->assertSame(['Inactive rule'], $inactive);
    }

    public function test_admin_creates_a_rule(): void
    {
        $this->login($this->adminUser());

        $this->postJson('/api/application-rules', $this->rulePayload())->assertStatus(201);

        $this->assertDatabaseHas('application_rules', [
            'ruleTitle' => 'Contract renewal rules',
            'pageKey' => 'salary-emp-details',
            'tabKey' => 'work',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'APPLICATION_RULE',
            'action' => 'CREATE',
        ]);
    }

    /**
     * The edit form is filled from the detail endpoint, not from the table row: the
     * list query omits ruleContent (up to 20k characters a row) precisely so it
     * stays light. These two tests pin both halves of that contract - if the list
     * ever starts shipping the full text, or show() stops returning it, edit breaks
     * again.
     */
    public function test_list_omits_rule_content_but_detail_endpoint_returns_it(): void
    {
        $this->login($this->adminUser());

        $rule = $this->createRule([
            'ruleTitle' => 'Employee Contract Rules',
            'ruleContent' => "First line.\nSecond line with detail.",
        ]);

        $row = $this->getJson('/api/application-rules')->assertOk()->json('data.0');

        $this->assertSame('Employee Contract Rules', $row['ruleTitle']);
        $this->assertArrayNotHasKey('ruleContent', $row, 'The list must not ship the full rule text.');

        // What the edit form actually reads.
        $detail = $this->getJson('/api/application-rules/'.$rule->ruleID)->assertOk()->json('rule');

        $this->assertSame('Employee Contract Rules', $detail['ruleTitle']);
        $this->assertSame('salary-emp-details', $detail['pageKey']);
        $this->assertSame('work', $detail['tabKey']);
        $this->assertSame("First line.\nSecond line with detail.", $detail['ruleContent']);
    }

    public function test_detail_endpoint_rejects_non_admin_and_soft_deleted_rules(): void
    {
        $this->login($this->nonAdminUserWithGrant());

        $rule = $this->createRule();

        $this->getJson('/api/application-rules/'.$rule->ruleID)->assertStatus(403);

        $this->login($this->adminUser());

        $rule->update(['status' => ApplicationRule::STATUS_DELETED]);

        $this->getJson('/api/application-rules/'.$rule->ruleID)->assertStatus(404);
    }

    public function test_admin_updates_a_rule(): void
    {
        $this->login($this->adminUser());

        $rule = $this->createRule();

        $this->putJson('/api/application-rules/'.$rule->ruleID, $this->rulePayload([
            'ruleTitle' => 'Updated title',
            'ruleContent' => 'Updated body.',
        ]))->assertOk();

        $this->assertDatabaseHas('application_rules', [
            'ruleID' => $rule->ruleID,
            'ruleTitle' => 'Updated title',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'APPLICATION_RULE',
            'action' => 'UPDATE',
        ]);
    }

    /**
     * Deleting is a flag, never a row removal, and a deleted rule disappears
     * from the admin list and from the in-app modal.
     */
    public function test_admin_soft_deletes_a_rule(): void
    {
        $this->login($this->adminUser());

        $rule = $this->createRule();

        $this->deleteJson('/api/application-rules/'.$rule->ruleID)->assertOk();

        // The row survives, re-flagged.
        $this->assertDatabaseHas('application_rules', [
            'ruleID' => $rule->ruleID,
            'status' => ApplicationRule::STATUS_DELETED,
        ]);

        $titles = array_column($this->getJson('/api/application-rules')->assertOk()->json('data'), 'ruleTitle');
        $this->assertNotContains('Contract renewal rules', $titles);

        $this->assertDatabaseHas('activity_logs', [
            'module' => 'APPLICATION_RULE',
            'action' => 'DELETE',
        ]);
    }

    public function test_admin_toggles_rule_status(): void
    {
        $this->login($this->adminUser());

        $rule = $this->createRule();

        $this->postJson('/api/application-rules/'.$rule->ruleID.'/status', ['status' => 0])->assertOk();
        $this->assertSame(0, ApplicationRule::query()->find($rule->ruleID)->status);

        $this->postJson('/api/application-rules/'.$rule->ruleID.'/status', ['status' => 1])->assertOk();
        $this->assertSame(1, ApplicationRule::query()->find($rule->ruleID)->status);
    }

    /**
     * An inactive rule stays out of the in-app modal even though it is still in
     * the admin list.
     */
    public function test_inactive_rule_is_hidden_from_the_modal(): void
    {
        $this->login($this->adminUser());

        $this->createRule(['status' => ApplicationRule::STATUS_INACTIVE]);

        $this->getJson('/api/application-rules/page?pageKey=salary-emp-details&tabKey=work')
            ->assertOk()
            ->assertJsonPath('rules', []);
    }

    // -----------------------------------------------------------------------
    // Validation
    // -----------------------------------------------------------------------

    public function test_rule_validation_rejects_bad_input(): void
    {
        $this->login($this->adminUser());

        $this->postJson('/api/application-rules', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ruleTitle', 'pageKey', 'ruleContent']);

        // pageKey doubles as the CASL subject, so it is kept to the shape of one.
        $this->postJson('/api/application-rules', $this->rulePayload(['pageKey' => 'Not A Subject']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('pageKey');

        $this->postJson('/api/application-rules', $this->rulePayload(['tabKey' => 'Not A Tab']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('tabKey');

        $this->postJson('/api/application-rules', $this->rulePayload(['ruleTitle' => str_repeat('a', 101)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('ruleTitle');

        $this->postJson('/api/application-rules', $this->rulePayload(['formButtonID' => 999999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('formButtonID');

        $this->assertDatabaseCount('application_rules', 0);
    }

    /**
     * An unfilled button box posts an empty string; it must be stored as NULL
     * (not '') so the rule's button link is genuinely "not set".
     */
    public function test_empty_button_and_tab_are_stored_as_null(): void
    {
        $this->login($this->adminUser());

        $this->postJson('/api/application-rules', $this->rulePayload([
            'tabKey' => '',
            'formButtonID' => '',
        ]))->assertStatus(201);

        $rule = ApplicationRule::query()->first();

        $this->assertNull($rule->tabKey);
        $this->assertNull($rule->formButtonID);
    }

    // -----------------------------------------------------------------------
    // Menu wiring
    // -----------------------------------------------------------------------

    /**
     * The sidebar navigates by route name (menu_master.hrefAction -> nav item
     * `to`), and every route on this controller is gated by can:*,application-rules.
     * The Vue file must therefore live at resources/js/pages/application-rules.vue
     * so unplugin-vue-router derives the route name "application-rules" - putting it
     * under pages/acl/ yields "acl-application-rules" and the menu link silently
     * dead-ends. This test pins the seeder side of that contract.
     */
    /**
     * Seeds the ACL foundation the rules screen hangs off: roles, the Access
     * Control menu tree, then the rules menu/form/grant on top of it.
     */
    private function seedAcl(): Role
    {
        $this->seed([RoleSeeder::class, AclSeeder::class, ApplicationRulesSeeder::class]);

        return Role::query()->where('ISDefault', 'Y')->firstOrFail();
    }

    public function test_seeded_menu_form_and_grant_use_the_route_name(): void
    {
        $adminRole = $this->seedAcl();

        $menu = Menu::query()
            ->where('menuName', 'Application Rules')
            ->whereNotNull('parentMenuID')
            ->first();

        $this->assertNotNull($menu, 'Application Rules menu was not seeded.');
        $this->assertSame(self::SUBJECT, $menu->hrefAction);
        $this->assertSame(1, $menu->status);

        // It must hang off the real Access Control group, not sit at the root.
        $parent = Menu::query()->find($menu->parentMenuID);
        $this->assertSame('Access Control', $parent->menuName);
        $this->assertNull($parent->parentMenuID);

        $form = Form::query()->where('menuID', $menu->menuID)->first();
        $this->assertNotNull($form);
        $this->assertSame(self::SUBJECT, $form->formName);
        $this->assertSame(1, $form->status);

        // Granted to the Admin (default) role only.
        $allocations = FormButtonAllocation::query()->where('formID', $form->formID)->get();

        $this->assertEqualsCanonicalizing([1, 2, 4, 5], $allocations->pluck('formButtonID')->toArray());

        foreach ($allocations as $allocation) {
            $this->assertDatabaseHas('user_role_details', [
                'userRoleID' => $adminRole->userRoleID,
                'formButtonAllocationID' => $allocation->formButtonAllocationID,
                'status' => 1,
            ]);
        }
    }

    /**
     * End-to-end through /api/auth/me: the screen must actually reach the admin's
     * sidebar, otherwise the page exists but nobody can navigate to it.
     */
    public function test_admin_menu_tree_includes_application_rules(): void
    {
        $adminRole = $this->seedAcl();

        $admin = User::factory()->create([
            'name' => 'Administrator',
            'email' => 'rulesadmin@demo.com',
            'user_name' => 'rulesadmin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'role_id' => $adminRole->userRoleID,
        ]);

        $this->login($admin);

        $menus = $this->getJson('/api/auth/me')->assertOk()->json('menus');

        $this->assertIsArray($menus);

        $accessControl = null;
        foreach ($menus as $node) {
            if (($node['menuName'] ?? '') === 'Access Control') {
                $accessControl = $node;
            }
        }

        $this->assertNotNull($accessControl, 'Access Control group missing from the menu tree.');

        $actions = array_column($accessControl['children'] ?? [], 'hrefAction');

        $this->assertContains(self::SUBJECT, $actions);
    }

    // -----------------------------------------------------------------------
    // In-app Rules button (forPage)
    // -----------------------------------------------------------------------

    public function test_user_can_read_the_rules_of_a_page_they_can_open(): void
    {
        $this->login($this->userWithOnlyReadOnPage());

        $this->createRule();

        $rules = $this->getJson('/api/application-rules/page?pageKey=salary-emp-details&tabKey=work')
            ->assertOk()
            ->json('rules');

        $this->assertCount(1, $rules);
        $this->assertSame('Contract renewal rules', $rules[0]['ruleTitle']);
    }

    /**
     * The Rules button must never become a way around the ACL: a user with no
     * read grant on the requested page is refused its rules.
     */
    public function test_user_cannot_read_rules_for_a_page_they_cannot_open(): void
    {
        $this->login($this->userWithOnlyReadOnPage());

        $this->createRule(['pageKey' => 'acl-roles']);

        $this->getJson('/api/application-rules/page?pageKey=acl-roles')
            ->assertStatus(403);
    }

    public function test_for_page_validates_the_keys(): void
    {
        $this->login($this->adminUser());

        $this->getJson('/api/application-rules/page')
            ->assertStatus(422)
            ->assertJsonValidationErrors('pageKey');

        $this->getJson('/api/application-rules/page?pageKey='.urlencode("x' OR 1=1 --"))
            ->assertStatus(422)
            ->assertJsonValidationErrors('pageKey');
    }

    /**
     * A rule filed against the page as a whole reaches every tab's button; a
     * rule filed against one tab reaches only that tab.
     */
    public function test_page_wide_and_tab_scoped_rules_respect_their_scope(): void
    {
        $this->login($this->userWithOnlyReadOnPage());

        $this->createRule(['ruleTitle' => 'Whole page', 'tabKey' => null]);
        $this->createRule(['ruleTitle' => 'Work only', 'tabKey' => 'work']);
        $this->createRule(['ruleTitle' => 'Bank only', 'tabKey' => 'bank']);

        $work = array_column(
            $this->getJson('/api/application-rules/page?pageKey=salary-emp-details&tabKey=work')->assertOk()->json('rules'),
            'ruleTitle',
        );

        $this->assertContains('Whole page', $work);
        $this->assertContains('Work only', $work);
        $this->assertNotContains('Bank only', $work);

        $bank = array_column(
            $this->getJson('/api/application-rules/page?pageKey=salary-emp-details&tabKey=bank')->assertOk()->json('rules'),
            'ruleTitle',
        );

        $this->assertContains('Whole page', $bank);
        $this->assertContains('Bank only', $bank);
        $this->assertNotContains('Work only', $bank);

        // No tab given -> only the page-wide rule.
        $all = array_column(
            $this->getJson('/api/application-rules/page?pageKey=salary-emp-details')->assertOk()->json('rules'),
            'ruleTitle',
        );

        $this->assertSame(['Whole page'], $all);
    }

    /**
     * The modal response carries only what it renders - a rule must not leak
     * audit columns or the button link back to the browser.
     */
    public function test_for_page_returns_only_display_fields(): void
    {
        $this->login($this->userWithOnlyReadOnPage());

        $this->createRule();

        $rule = $this->getJson('/api/application-rules/page?pageKey=salary-emp-details&tabKey=work')
            ->assertOk()
            ->json('rules.0');

        $this->assertSame(['ruleID', 'ruleTitle', 'ruleContent'], array_keys($rule));
    }
}

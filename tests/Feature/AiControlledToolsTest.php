<?php

namespace Tests\Feature;

use App\Models\CountryMaster;
use App\Models\EmpMaster;
use App\Models\Role;
use App\Models\User;
use App\Services\AI\AIToolRunner;
use App\Services\PermissionService;
use Database\Seeders\AclSeeder;
use Database\Seeders\AiAssistantSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AiControlledToolsTest extends TestCase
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
            AiAssistantSeeder::class,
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

    /** @var array<string, User> */
    private array $actors = [];

    private function admin(): User
    {
        return $this->actors['admin'] ??= $this->user('tools-admin@demo.com', 'Admin');
    }

    private function doctor(): User
    {
        return $this->actors['doctor'] ??= $this->user('tools-doctor@demo.com', 'Doctor');
    }

    /** @return array<string, mixed> */
    private function module(string $key): array
    {
        return resolve(AIToolRunner::class)->module($key);
    }

    // ---------------------------------------------------------------- catalog

    public function test_every_module_exposes_search_and_get_tools(): void
    {
        $tools = resolve(AIToolRunner::class)->tools();

        $names = array_map(fn (array $t) => $t['name'], $tools);

        foreach (['country', 'user', 'employee', 'role', 'menu', 'form', 'button', 'center'] as $module) {
            $this->assertContains('search_'.$module, $names);
            $this->assertContains('get_'.$module, $names);
        }

        foreach ($tools as $tool) {
            $this->assertArrayHasKey('name', $tool);
            $this->assertArrayHasKey('description', $tool);
            $this->assertArrayHasKey('subject', $tool);
            $this->assertArrayHasKey('parameters', $tool);
            $this->assertArrayHasKey('properties', $tool['parameters']);
            $this->assertArrayHasKey('required', $tool['parameters']);
        }
    }

    // ------------------------------------------------------------------- get

    public function test_get_returns_existing_record_for_admin(): void
    {
        $country = CountryMaster::create(['countryName' => 'Atlantis', 'status' => 1]);
        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => 'get the country with id '.$country->countryID,
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('Atlantis', (string) $reply);
    }

    public function test_get_uses_hash_syntax(): void
    {
        $country = CountryMaster::create(['countryName' => 'Gondwana', 'status' => 1]);
        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => 'country #'.$country->countryID,
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('Gondwana', (string) $reply);
    }

    public function test_get_missing_id_returns_not_found(): void
    {
        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => 'get the country with id 999999',
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('999999', (string) $reply);
        $this->assertStringContainsString('No country', (string) $reply);
    }

    public function test_doctor_cannot_get_country_by_id(): void
    {
        $country = CountryMaster::create(['countryName' => 'Forbiddenia', 'status' => 1]);
        $this->loginAs($this->doctor());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => 'get the country with id '.$country->countryID,
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('permission', strtolower((string) $reply));
        $this->assertStringNotContainsString('Forbiddenia', (string) $reply);
    }

    // ---------------------------------------------------------------- search

    public function test_search_finds_matching_records_for_admin(): void
    {
        CountryMaster::create(['countryName' => 'Atlantis', 'status' => 1]);
        CountryMaster::create(['countryName' => 'Australia', 'status' => 1]);
        CountryMaster::create(['countryName' => 'Brazil', 'status' => 1]);
        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => 'search for countries named aus',
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('Australia', (string) $reply);
        $this->assertStringNotContainsString('Atlantis', (string) $reply);
        $this->assertStringNotContainsString('Brazil', (string) $reply);
    }

    public function test_search_with_no_match_reports_nothing_found(): void
    {
        CountryMaster::create(['countryName' => 'Atlantis', 'status' => 1]);
        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => 'search for countries named nonexistentland',
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString("couldn't find", (string) $reply);
        $this->assertStringContainsString('nonexistentland', (string) $reply);
    }

    public function test_search_respects_role_permissions(): void
    {
        CountryMaster::create(['countryName' => 'Atlantis', 'status' => 1]);
        $this->loginAs($this->doctor());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => 'search for countries named atl',
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('permission', strtolower((string) $reply));
        $this->assertStringNotContainsString('Atlantis', (string) $reply);
    }

    public function test_search_with_injected_patterns_never_matches_rows(): void
    {
        CountryMaster::create(['countryName' => "x' OR '1'='1", 'status' => 1]);
        $this->loginAs($this->admin());

        $reply = $this->postJson('/api/ai/chat', [
            'message' => "search for countries named 'x' OR '1'='1' --",
        ])->assertOk()->json('assistant_message.message');

        // The wildcard string is echoed as a literal keyword; it must never explode
        // into a SQL match that returns every row.
        $this->assertStringContainsString("couldn't find", (string) $reply);
    }

    // ------------------------------------------------------------ unit-level

    public function test_tool_schema_lists_read_subject_for_each_module(): void
    {
        $tools = resolve(AIToolRunner::class)->tools();

        foreach (['masters-country', 'acl-users', 'salary-emp-details', 'acl-roles', 'acl-menus', 'acl-forms', 'acl-buttons'] as $subject) {
            $this->assertNotEmpty(array_filter(
                $tools,
                fn (array $t) => $t['subject'] === $subject,
            ));
        }
    }

    public function test_search_tool_never_returns_records_from_unselected_columns(): void
    {
        $admin = $this->admin();
        $tools = new AIToolRunner(app(PermissionService::class));
        $result = $tools->search($admin, $this->module('user'), $admin->name, limit: 10);

        $this->assertTrue($result['permitted']);
        $this->assertNotEmpty($result['rows']);

        foreach ($result['rows'] as $row) {
            // Audited, minimised payload: only columns in the module schema.
            $this->assertArrayHasKey('id', $row);
            $this->assertArrayHasKey('name', $row);
            $this->assertArrayNotHasKey('password', $row);
            $this->assertArrayNotHasKey('remember_token', $row);
        }
    }

    // -------------------------------------------------------------- employees

    private function employee(string $firstName, string $lastName, string $empCode): EmpMaster
    {
        return EmpMaster::create([
            'empCode' => $empCode,
            'empFirstName' => $firstName,
            'empLastName' => $lastName,
            'empFatherName' => 'Father',
            'gender' => 2,
            'marritalStatus' => 1,
            'dateOfBirth' => '1990-05-05',
            'bloodGroup' => 'B+',
            'residentType' => 1,
            'agencyemp' => 0,
            'status' => 1,
            'createdUser' => 1,
            'createdDateTime' => now(),
            'modifiedUser' => 1,
            'modifiedDateTime' => now(),
        ]);
    }

    public function test_employee_keyword_resolves_to_the_employee_module(): void
    {
        $tools = resolve(AIToolRunner::class);

        foreach (['employee list', 'how many employees', 'show me the employees', 'staff list'] as $question) {
            $module = $tools->module($question);

            $this->assertNotNull($module, $question);
            $this->assertSame('employee', $module['key'], $question);
            $this->assertSame('salary-emp-details', $module['subject'], $question);
        }
    }

    public function test_user_keyword_still_resolves_to_the_user_module(): void
    {
        $tools = resolve(AIToolRunner::class);

        foreach (['user list', 'how many users', 'users'] as $question) {
            $module = $tools->module($question);

            $this->assertNotNull($module, $question);
            $this->assertSame('user', $module['key'], $question);
        }
    }

    public function test_employee_list_query_returns_employees_and_not_users(): void
    {
        $employee = $this->employee('Priya', 'Patil', 'CIMH0000001');
        $this->loginAs($this->admin());

        $reply = (string) $this->postJson('/api/ai/chat', [
            'message' => 'employee list',
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('Employees', $reply);
        $this->assertStringContainsString((string) $employee->empCode, $reply);
        $this->assertStringContainsString('Priya', $reply);
        $this->assertStringNotContainsString('current Users', $reply);
        $this->assertStringNotContainsString($this->admin()->email, $reply);
    }

    public function test_employee_search_matches_first_last_name_and_code(): void
    {
        $employee = $this->employee('Anita', 'Sharma', 'CIMH0000002');
        $tools = new AIToolRunner(app(PermissionService::class));

        foreach (['Anita', 'Sharma', 'CIMH0000002'] as $needle) {
            $result = $tools->search($this->admin(), $this->module('employee'), $needle);

            $this->assertTrue($result['permitted']);
            $this->assertNotEmpty($result['rows'], $needle);
            $this->assertSame($employee->empCode, $result['rows'][0]['empCode'], $needle);
        }
    }

    public function test_employee_tool_never_returns_sensitive_columns(): void
    {
        $employee = $this->employee('Vikram', 'Rao', 'CIMH0000003');
        $result = (new AIToolRunner(app(PermissionService::class)))
            ->summarize($this->admin(), $this->module('employee'), limit: 10);

        $this->assertTrue($result['permitted']);

        $row = collect($result['rows'])->firstWhere('empCode', $employee->empCode);

        $this->assertNotNull($row);

        foreach (['adharNo', 'panNo', 'mobNo1', 'bankAccNo', 'UANNo', 'emailID1'] as $sensitive) {
            $this->assertArrayNotHasKey($sensitive, $row);
        }
    }

    public function test_doctor_cannot_read_the_employee_list(): void
    {
        $this->employee('Hidden', 'Person', 'CIMH0000004');
        $this->loginAs($this->doctor());

        $reply = (string) $this->postJson('/api/ai/chat', [
            'message' => 'employee list',
        ])->assertOk()->json('assistant_message.message');

        $this->assertStringContainsString('permission', strtolower($reply));
        $this->assertStringNotContainsString('CIMH0000004', $reply);
        $this->assertStringNotContainsString('Hidden', $reply);
    }
}

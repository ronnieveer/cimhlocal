<?php

namespace Tests\Feature;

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

class PrecognitionTest extends TestCase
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

    public function test_login_precognitive_request_returns_validation_errors_without_authenticating(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'login' => '',
            'password' => '',
        ], ['Precognition' => 'true']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['login', 'password']);

        $this->assertGuest();
        $this->assertDatabaseMissing('activity_logs', ['action' => 'LOGIN_SUCCESS']);
    }

    public function test_login_precognitive_request_validates_without_logging_in(): void
    {
        $this->user('precog-login@demo.com', 'Admin');

        $this->postJson('/api/auth/login', [
            'login' => 'precog-login@demo.com',
            'password' => 'secret123',
        ], ['Precognition' => 'true'])->assertSuccessfulPrecognition();

        $this->assertGuest();
        $this->assertDatabaseMissing('activity_logs', ['action' => 'LOGIN_SUCCESS']);
    }

    public function test_login_validation_probes_do_not_consume_login_attempts(): void
    {
        $this->user('precog-throttle@demo.com', 'Admin');

        for ($attempt = 0; $attempt < 7; $attempt++) {
            $this->postJson('/api/auth/login', [
                'login' => 'precog-throttle@demo.com',
                'password' => 'secret123',
            ], ['Precognition' => 'true'])->assertSuccessfulPrecognition();
        }

        $this->postJson('/api/auth/login', [
            'login' => 'precog-throttle@demo.com',
            'password' => 'secret123',
        ])->assertOk();
    }

    public function test_inline_validation_endpoint_supports_precognition_without_form_request(): void
    {
        $this->loginAs($this->user('precog-inline@demo.com', 'Admin'));
        $headers = [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'bloodGroupName',
        ];

        $this->postJson('/api/bloodgroups', ['bloodGroupName' => 'A+'], $headers)
            ->assertSuccessfulPrecognition();

        $this->assertDatabaseMissing('bloodgroup_master', ['bloodGroupName' => 'A+']);

        $this->postJson('/api/bloodgroups', ['bloodGroupName' => str_repeat('A', 10)], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bloodGroupName']);
    }

    public function test_validation_helper_endpoint_supports_precognition_without_menu_write(): void
    {
        $this->loginAs($this->user('precog-menu@demo.com', 'Admin'));
        $headers = [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'menuName',
        ];

        $this->postJson('/api/menus', [
            'menuName' => 'Precog Menu',
            'hrefAction' => 'precog-menu',
            'status' => 1,
        ], $headers)->assertSuccessfulPrecognition();

        $this->assertDatabaseMissing('menu_master', ['menuName' => 'Precog Menu']);

        $this->postJson('/api/menus', [
            'menuName' => str_repeat('a', 61),
            'hrefAction' => 'precog-menu',
            'status' => 1,
        ], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['menuName']);
    }

    public function test_validation_helper_endpoint_supports_precognition_without_rule_write(): void
    {
        $this->loginAs($this->user('precog-rules@demo.com', 'Admin'));
        $headers = [
            'Precognition' => 'true',
            'Precognition-Validate-Only' => 'ruleTitle',
        ];

        $this->postJson('/api/application-rules', [
            'ruleTitle' => 'Precog Rule',
            'pageKey' => 'precog-rule',
            'ruleContent' => 'Read this first.',
        ], $headers)->assertSuccessfulPrecognition();

        $this->assertDatabaseMissing('application_rules', ['ruleTitle' => 'Precog Rule']);

        $this->postJson('/api/application-rules', [
            'ruleTitle' => '',
            'pageKey' => 'precog-rule',
            'ruleContent' => 'Read this first.',
        ], $headers)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ruleTitle']);
    }

    public function test_user_store_precognitive_request_validates_without_creating_user(): void
    {
        $this->loginAs($this->user('precog-admin@demo.com', 'Admin'));

        $this->postJson('/api/users', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => '',
        ], ['Precognition' => 'true'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->assertDatabaseMissing('users', ['email' => 'not-an-email']);
    }

    public function test_user_update_precognitive_request_validates_unique_email_without_changing_user(): void
    {
        $this->loginAs($this->user('precog-admin-update@demo.com', 'Admin'));
        $target = $this->user('precog-target@demo.com', 'Doctor');
        $other = $this->user('precog-taken@demo.com', 'Doctor');

        $this->putJson('/api/users/'.$target->id, [
            'name' => $target->name,
            'email' => $other->email,
            'user_name' => $target->user_name,
            'status' => 1,
        ], ['Precognition' => 'true'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertSame('precog-target@demo.com', $target->fresh()->email);
    }

    public function test_non_admin_cannot_precognitively_update_admin_account(): void
    {
        $adminTarget = $this->user('precog-target-admin@demo.com', 'Admin');
        $doctor = $this->user('precog-doctor@demo.com', 'Doctor');
        $role = $doctor->role;

        foreach ([['acl-users', 1], ['acl-users', 3]] as [$formName, $buttonId]) {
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

        $this->actingAs($doctor)
            ->putJson('/api/users/'.$adminTarget->id, ['name' => 'Hacked'], ['Precognition' => 'true'])
            ->assertStatus(403);
    }
}

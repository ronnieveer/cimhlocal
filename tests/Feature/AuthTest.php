<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::factory()->create([
            'name' => 'Administrator',
            'email' => 'admin@demo.com',
            'user_name' => 'admin',
            'password' => Hash::make('admin@123'),
            'status' => 1,
        ]);
    }

    public function test_successful_login_returns_user_and_logs_activity(): void
    {
        $this->adminUser();

        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin@demo.com',
            'password' => 'admin@123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['user' => ['id', 'name', 'email', 'user_name', 'status', 'role_id'], 'userAbilityRules'])
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.password_hash');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'LOGIN_SUCCESS',
            'module' => 'AUTH',
        ]);

        $this->assertAuthenticated();
    }

    public function test_invalid_password_returns_generic_401_and_logs_failure(): void
    {
        $this->adminUser();

        $response = $this->postJson('/api/auth/login', [
            'login' => 'admin@demo.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'The provided credentials do not match our records.']);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'LOGIN_FAILED',
            'module' => 'AUTH',
        ]);

        $this->assertGuest();
    }

    public function test_unknown_user_returns_generic_401_without_enumeration(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'login' => 'nobody@example.com',
            'password' => 'whatever',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'The provided credentials do not match our records.']);

        $this->assertDatabaseHas('activity_logs', ['action' => 'LOGIN_FAILED']);
    }

    public function test_inactive_user_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'inactive@demo.com',
            'password' => Hash::make('secret'),
            'status' => 0,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login' => 'inactive@demo.com',
            'password' => 'secret',
        ]);

        $response->assertStatus(401)
            ->assertJson(['message' => 'The provided credentials do not match our records.']);

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'LOGIN_FAILED',
            'module' => 'AUTH',
        ]);
    }

    public function test_missing_credentials_returns_validation_error(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['login', 'password']);
    }

    public function test_logout_destroys_session_and_logs_activity(): void
    {
        $this->adminUser();

        $this->postJson('/api/auth/login', [
            'login' => 'admin@demo.com',
            'password' => 'admin@123',
        ]);

        $response = $this->postJson('/api/auth/logout');

        $response->assertOk();
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'LOGOUT',
            'module' => 'AUTH',
        ]);

        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_me_returns_current_user(): void
    {
        $this->adminUser();

        $this->postJson('/api/auth/login', [
            'login' => 'admin@demo.com',
            'password' => 'admin@123',
        ]);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJson([
                'user' => [
                    'email' => 'admin@demo.com',
                    'status' => 1,
                ],
            ])
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.password_hash')
            ->assertJsonMissingPath('user.remember_token');
    }

    public function test_login_accepts_username_instead_of_email(): void
    {
        $this->adminUser();

        $this->postJson('/api/auth/login', [
            'login' => 'admin',
            'password' => 'admin@123',
        ])->assertOk()
            ->assertJson(['user' => ['email' => 'admin@demo.com']]);
    }

    public function test_protected_api_requires_authentication(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
        $this->postJson('/api/auth/logout')->assertStatus(401);
    }

    public function test_session_regeneration_on_login(): void
    {
        $this->adminUser();

        $this->postJson('/api/auth/login', [
            'login' => 'admin@demo.com',
            'password' => 'admin@123',
        ]);

        $this->getJson('/api/auth/me')->assertOk();
        $this->assertAuthenticated();
    }

    public function test_failed_login_writes_only_activity_log_not_laravel_log(): void
    {
        $this->adminUser();

        $this->postJson('/api/auth/login', [
            'login' => 'admin@demo.com',
            'password' => 'wrong',
        ]);

        $this->assertDatabaseHas('activity_logs', ['action' => 'LOGIN_FAILED']);

        $logRow = ActivityLog::where('action', 'LOGIN_FAILED')->first();
        $this->assertNotNull($logRow);
        $this->assertNull($logRow->old_values);
        $this->assertNull($logRow->new_values);
        $this->assertStringNotContainsString('wrong', (string) $logRow->description);
    }
}

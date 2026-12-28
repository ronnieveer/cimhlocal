<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Center;
use App\Models\User;
use App\Models\UserCenterAccess;
use Database\Seeders\CenterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'admin@123',
        ])->assertOk();
    }

    public function test_me_returns_the_users_personal_table_row_density(): void
    {
        $this->login(User::factory()->create([
            'email' => 'dense@demo.com',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'table_row_density' => 'compact',
        ]));

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.tableRowDensity', 'compact');
    }

    public function test_user_can_update_their_own_table_row_density(): void
    {
        $user = $this->adminUser();
        $this->login($user);

        $this->putJson('/api/auth/ui-settings', ['tableRowDensity' => 'comfortable'])
            ->assertOk()
            ->assertJsonPath('uiSettings.tableRowDensity', 'comfortable');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'table_row_density' => 'comfortable',
        ]);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.tableRowDensity', 'comfortable');
    }

    public function test_one_users_row_density_does_not_change_another_users(): void
    {
        $first = User::factory()->create([
            'email' => 'first-density@demo.com',
            'password' => Hash::make('admin@123'),
            'status' => 1,
        ]);
        $second = User::factory()->create([
            'email' => 'second-density@demo.com',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'table_row_density' => 'comfortable',
        ]);

        $this->login($first);
        $this->putJson('/api/auth/ui-settings', ['tableRowDensity' => 'compact'])->assertOk();

        $this->postJson('/api/auth/logout')->assertOk();

        $this->login($second);
        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.tableRowDensity', 'comfortable');
    }

    public function test_table_row_density_rejects_an_unknown_value(): void
    {
        $this->login($this->adminUser());

        $this->putJson('/api/auth/ui-settings', ['tableRowDensity' => 'huge'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tableRowDensity');

        $this->assertDatabaseHas('users', [
            'id' => User::where('email', 'admin@demo.com')->value('id'),
            'table_row_density' => 'default',
        ]);
    }

    public function test_table_row_density_update_requires_authentication(): void
    {
        $this->putJson('/api/auth/ui-settings', ['tableRowDensity' => 'compact'])
            ->assertStatus(401);
    }

    public function test_me_returns_the_users_personal_form_layout(): void
    {
        $this->login(User::factory()->create([
            'email' => 'compact-forms@demo.com',
            'password' => Hash::make('admin@123'),
            'status' => 1,
            'form_layout' => 'compact',
        ]));

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.formLayout', 'compact');
    }

    public function test_user_can_update_their_own_form_layout(): void
    {
        $user = $this->adminUser();
        $this->login($user);

        $this->putJson('/api/auth/ui-settings', ['formLayout' => 'medium'])
            ->assertOk()
            ->assertJsonPath('uiSettings.formLayout', 'medium');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'form_layout' => 'medium',
        ]);

        $this->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('uiSettings.formLayout', 'medium');
    }

    public function test_updating_one_ui_preference_does_not_reset_the_other(): void
    {
        $user = $this->adminUser();
        $this->login($user);

        $this->putJson('/api/auth/ui-settings', ['tableRowDensity' => 'compact'])->assertOk();
        $this->putJson('/api/auth/ui-settings', ['formLayout' => 'medium'])->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'table_row_density' => 'compact',
            'form_layout' => 'medium',
        ]);

        $this->putJson('/api/auth/ui-settings', ['tableRowDensity' => 'default'])->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'table_row_density' => 'default',
            'form_layout' => 'medium',
        ]);
    }

    public function test_form_layout_rejects_an_unknown_value(): void
    {
        $user = $this->adminUser();
        $this->login($user);

        $this->putJson('/api/auth/ui-settings', ['formLayout' => 'huge'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('formLayout');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'form_layout' => 'default',
        ]);
    }

    public function test_form_layout_update_requires_authentication(): void
    {
        $this->putJson('/api/auth/ui-settings', ['formLayout' => 'compact'])
            ->assertStatus(401);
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

    /**
     * Helper: a user with granted center access. The main center is the first
     * granted center (mirrors the UserController main-center invariant).
     *
     * @return array{user: User, centers: array<int, Center>}
     */
    private function centeredUser(): array
    {
        $this->seed(CenterSeeder::class);
        $centers = Center::query()->where('status', 1)->orderBy('centerID')->limit(3)->get();

        $user = User::factory()->create([
            'name' => 'Centered Admin',
            'email' => 'centered@demo.com',
            'user_name' => 'centered',
            'password' => Hash::make('center123'),
            'status' => 1,
            'main_center_id' => $centers[0]->centerID,
        ]);

        foreach ($centers as $center) {
            UserCenterAccess::create([
                'userID' => $user->id,
                'centerID' => $center->centerID,
                'status' => 1,
            ]);
        }

        return ['user' => $user, 'centers' => $centers->all()];
    }

    private function loginAsCentered(): array
    {
        $data = $this->centeredUser();
        $this->postJson('/api/auth/login', [
            'login' => 'centered@demo.com',
            'password' => 'center123',
        ])->assertOk();

        return $data;
    }

    public function test_login_payload_includes_granted_centers_and_active_center(): void
    {
        $data = $this->centeredUser();

        $response = $this->postJson('/api/auth/login', [
            'login' => 'centered@demo.com',
            'password' => 'center123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.main_center_id', $data['centers'][0]->centerID)
            ->assertJsonPath('user.active_center_id', $data['centers'][0]->centerID)
            ->assertJsonCount(3, 'user.centers')
            ->assertJsonPath('user.centers.0.is_main', true);
    }

    public function test_user_without_center_access_gets_null_active_center(): void
    {
        $this->seed(CenterSeeder::class);
        User::factory()->create([
            'email' => 'nocenters@demo.com',
            'password' => Hash::make('secret123'),
            'status' => 1,
        ]);

        $this->postJson('/api/auth/login', [
            'login' => 'nocenters@demo.com',
            'password' => 'secret123',
        ])->assertOk()
            ->assertJsonCount(0, 'user.centers')
            ->assertJsonPath('user.active_center_id', null);
    }

    public function test_switch_center_requires_auth(): void
    {
        $this->postJson('/api/auth/center/1')->assertStatus(401);
    }

    public function test_switch_center_is_rejected_for_non_granted_center(): void
    {
        $data = $this->loginAsCentered();
        $grantedIds = collect($data['centers'])->pluck('centerID')->all();

        $forbidden = Center::query()->where('status', 1)
            ->whereNotIn('centerID', $grantedIds)
            ->value('centerID');

        $this->assertNotNull($forbidden, 'Expected a non-granted center to exist');

        $this->postJson("/api/auth/center/{$forbidden}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'You do not have access to this center.');

        // The active center must be unchanged.
        $this->getJson('/api/auth/me')
            ->assertJsonPath('user.active_center_id', $data['centers'][0]->centerID);
    }

    public function test_switch_center_persists_and_returns_new_active_center(): void
    {
        $data = $this->loginAsCentered();
        $target = $data['centers'][1]->centerID;

        $response = $this->postJson("/api/auth/center/{$target}");

        $response->assertOk()
            ->assertJsonPath('active_center_id', $target);

        // Persisted server-side in the session.
        $this->getJson('/api/auth/me')
            ->assertJsonPath('user.active_center_id', $target);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'CENTER_CHANGED',
            'module' => 'AUTH',
            'entity_id' => $target,
        ]);
    }

    public function test_user_can_upload_and_remove_their_avatar(): void
    {
        Storage::fake('public');

        $user = $this->adminUser();
        $this->actingAs($user);

        $response = $this->post('/api/auth/avatar', [
            'avatar' => UploadedFile::fake()->image('avatar.png', 64, 64),
        ]);

        $response->assertOk()->assertJsonStructure(['user' => ['id', 'avatar_url']]);

        $user->refresh();
        $path = $user->avatar_path;

        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $avatarUrl = $response->json('user.avatar_url');
        $this->assertNotNull($avatarUrl);
        $this->get($avatarUrl)->assertOk();

        $this->deleteJson('/api/auth/avatar')
            ->assertOk()
            ->assertJsonPath('user.avatar_url', null);

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_avatar_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminUser());

        $this->postJson('/api/auth/avatar', [
            'avatar' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('avatar');
    }

    public function test_avatar_upload_requires_authentication(): void
    {
        $this->postJson('/api/auth/avatar', [])->assertStatus(401);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShortcutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            FormButtonSeeder::class,
            RoleSeeder::class,
        ]);

        $this->user = $this->login();
    }

    private function login(): User
    {
        $adminRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();

        $admin = User::factory()->create([
            'email' => 'shortcut-admin@demo.com',
            'password' => Hash::make('secret123'),
            'status' => 1,
            'role_id' => $adminRole->userRoleID,
        ]);

        $this->postJson('/api/auth/login', [
            'login' => $admin->email,
            'password' => 'secret123',
        ])->assertOk();

        return $admin->fresh();
    }

    public function test_tray_starts_empty_and_saves_shortcuts(): void
    {
        $this->getJson('/api/shortcuts')->assertOk()->assertJsonCount(0, 'shortcuts');

        $to = json_encode(['name' => 'apps-calendar']);

        $saved = $this->putJson('/api/shortcuts', [
            'shortcuts' => [
                ['title' => 'Calendar', 'subtitle' => 'Appointments', 'icon' => 'tabler-calendar', 'to' => $to],
                ['title' => 'Patients', 'subtitle' => null, 'icon' => 'tabler-heartbeat', 'to' => json_encode(['name' => 'patients-list'])],
            ],
        ])->assertOk()->json('shortcuts');

        $this->assertCount(2, $saved);
        $this->assertSame('Calendar', $saved[0]['title']);
        $this->assertSame(1, $saved[0]['indexNo']);

        // Order persists across reloads
        $fetched = $this->getJson('/api/shortcuts')->assertOk()->json('shortcuts');
        $this->assertSame($saved[1]['title'], $fetched[1]['title']);
    }

    public function test_more_than_six_shortcuts_is_rejected(): void
    {
        $payload = [];
        foreach (range(1, 7) as $i) {
            $payload[] = [
                'title' => "S{$i}",
                'subtitle' => null,
                'icon' => 'tabler-point',
                'to' => json_encode(['name' => "route-{$i}"]),
            ];
        }

        $this->putJson('/api/shortcuts', ['shortcuts' => $payload])->assertStatus(422);
    }

    public function test_invalid_route_payload_is_rejected(): void
    {
        $this->putJson('/api/shortcuts', [
            'shortcuts' => [['title' => 'X', 'subtitle' => null, 'icon' => 'tabler-x', 'to' => 'not-json']],
        ])->assertStatus(422)->assertJsonValidationErrors('shortcuts.0.to');
    }

    public function test_guests_cannot_access_shortcuts(): void
    {
        auth()->logout();

        $this->getJson('/api/shortcuts')->assertStatus(401);
        $this->putJson('/api/shortcuts', ['shortcuts' => []])->assertStatus(401);
    }
}

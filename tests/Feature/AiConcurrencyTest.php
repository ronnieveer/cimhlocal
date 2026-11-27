<?php

namespace Tests\Feature;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AclSeeder;
use Database\Seeders\AiAssistantSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * STEP 16 - the chat backend under bursts of concurrent-style traffic:
 * the per-user rate limiter on /api/ai/chat (20/minute) and message
 * integrity when turns land close together in one conversation.
 */
class AiConcurrencyTest extends TestCase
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

        config(['ai.enabled' => true]);
        config(['ai.provider' => 'legacy']);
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
        return $this->user('conc-admin@demo.com', 'Admin');
    }

    private function doctor(): User
    {
        return $this->user('conc-doctor@demo.com', 'Doctor');
    }

    public function test_chat_burst_past_20_per_minute_is_rejected(): void
    {
        $this->loginAs($this->admin());

        // The first AI_LOCAL_... limit window allows 20 turns; the 21st must be throttled.
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/ai/chat', ['message' => 'show me the countries'])
                ->assertOk();
        }

        $this->postJson('/api/ai/chat', ['message' => 'show me the countries'])
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_rate_limit_is_isolated_per_user(): void
    {
        $this->loginAs($this->admin());

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/ai/chat', ['message' => 'show me the countries'])
                ->assertOk();
        }

        // Admin is now exhausted...
        $this->postJson('/api/ai/chat', ['message' => 'show me the countries'])
            ->assertStatus(429);

        // ...but another user starts with a fresh bucket.
        $this->loginAs($this->doctor());
        $this->postJson('/api/ai/chat', ['message' => 'how many countries'])
            ->assertOk();
    }

    public function test_rapid_turns_in_one_conversation_stay_ordered_and_complete(): void
    {
        $this->loginAs($this->admin());

        $first = $this->postJson('/api/ai/chat', ['message' => 'show me the countries'])
            ->assertOk()
            ->json('conversation.id');

        $conversation = AiConversation::query()->findOrFail($first);

        // Three more turns land back-to-back in the same conversation.
        foreach (['how many countries', 'show me the countries', 'how many countries'] as $message) {
            $this->postJson('/api/ai/chat', ['conversation_id' => $first, 'message' => $message])
                ->assertOk();
        }

        $turns = AiMessage::query()
            ->where('conversation_id', $first)
            ->orderBy('id')
            ->get();

        // 2 messages per turn, no duplicates, user/assistant interleaved.
        $this->assertCount(8, $turns);

        $conversation->refresh();
        $this->assertNotNull($conversation->last_message_at);

        for ($i = 0; $i < $turns->count(); $i++) {
            $this->assertSame($i % 2 === 0 ? 'user' : 'assistant', (string) $turns[$i]->role);
        }
    }
}

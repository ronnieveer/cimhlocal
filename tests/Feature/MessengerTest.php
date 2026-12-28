<?php

namespace Tests\Feature;

use App\Events\Messenger\ConversationUpdated;
use App\Events\Messenger\UserProfileUpdated;
use App\Jobs\Messenger\NotifyMessageRecipients;
use App\Models\Center;
use App\Models\CompanyMaster;
use App\Models\MessengerConversation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AclSeeder;
use Database\Seeders\CenterSeeder;
use Database\Seeders\FormButtonSeeder;
use Database\Seeders\MessengerSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class MessengerTest extends TestCase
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
            MessengerSeeder::class,
        ]);
    }

    private function makeUser(string $email, string $roleName = 'Admin'): User
    {
        $role = Role::query()->where('userRoleName', $roleName)->firstOrFail();

        return User::factory()->create([
            'email' => $email,
            'password' => Hash::make('secret123'),
            'status' => 1,
            'role_id' => $role->userRoleID,
        ]);
    }

    private function login(User $user): void
    {
        $this->postJson('/api/auth/login', [
            'login' => $user->email,
            'password' => 'secret123',
        ])->assertOk();
    }

    private function makeCompanyWithCenter(string $shortName, string $centerName): Center
    {
        $company = CompanyMaster::query()->create([
            'companyFullName' => $shortName,
            'companyShortName' => $shortName,
            'companyAddress' => 'Pune',
            'city' => 'Pune',
            'companyPhone1' => '0000000000',
            'companyPhone2' => '',
            'companyEmail1' => 'info@example.com',
            'companyEmail2' => '',
            'comRegNo' => '',
            'coacname' => '',
            'coacno' => '',
            'cobank' => '',
            'cobranch' => '',
            'coifsc' => '',
            'codirector' => '',
            'codesig' => '',
            'note' => '',
            'image' => '',
            'qrbank' => '',
        ]);

        return Center::query()->create([
            'centerName' => $centerName,
            'companyMasterID' => $company->companyID,
            'status' => 1,
        ]);
    }

    public function test_admin_can_get_messenger_config(): void
    {
        $admin = $this->makeUser('admin-msg@test.com');
        $this->login($admin);

        $this->getJson('/api/messenger/config')
            ->assertOk()
            ->assertJsonPath('data.can_read', true)
            ->assertJsonPath('data.can_create', true);
    }

    public function test_user_can_create_dm_send_message_and_mark_read(): void
    {
        $admin = $this->makeUser('admin-dm@test.com');
        $other = $this->makeUser('doctor-dm@test.com', 'Doctor');
        $this->login($admin);

        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $other->id])
            ->assertCreated()
            ->json('data');

        $conversationId = $dm['id'];
        $this->assertNotNull($conversationId);

        $message = $this->postJson("/api/messenger/conversations/{$conversationId}/messages", [
            'body' => 'Hello there',
            'client_request_id' => 'req-1',
        ])->assertCreated()->json('data');

        $this->assertSame('Hello there', $message['body']);

        $message2 = $this->postJson("/api/messenger/conversations/{$conversationId}/messages", [
            'body' => 'Hello there',
            'client_request_id' => 'req-1',
        ])->assertCreated()->json('data');
        $this->assertSame($message['id'], $message2['id']);

        $this->getJson("/api/messenger/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.body', 'Hello there');

        $this->postJson("/api/messenger/conversations/{$conversationId}/read", [
            'last_read_message_id' => $message['id'],
        ])->assertOk()->assertJsonPath('data.unread_count', 0);
    }

    public function test_dm_exposes_read_receipts_after_recipient_opens_conversation(): void
    {
        $sender = $this->makeUser('sender-receipts@test.com');
        $recipient = $this->makeUser('recipient-receipts@test.com', 'Doctor');
        $this->login($sender);

        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $recipient->id])
            ->assertCreated()
            ->json('data');

        $message = $this->postJson("/api/messenger/conversations/{$dm['id']}/messages", [
            'body' => 'Are you there?',
        ])->assertCreated()->json('data');

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($recipient);

        $unread = $this->getJson("/api/messenger/conversations/{$dm['id']}")
            ->assertOk()
            ->json('data');

        $this->assertSame(1, $unread['unread_count']);

        $this->postJson("/api/messenger/conversations/{$dm['id']}/read", [
            'last_read_message_id' => $message['id'],
        ])->assertOk();

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($sender);

        $show = $this->getJson("/api/messenger/conversations/{$dm['id']}")
            ->assertOk()
            ->json('data');

        $receipts = collect($show['read_receipts'])->keyBy('user_id');

        $this->assertTrue($receipts->has($recipient->id));
        $this->assertSame($message['id'], $receipts->get($recipient->id)['last_read_message_id']);
    }

    public function test_group_creation_without_title_uses_company_default_name_and_keeps_custom_titles(): void
    {
        $center = $this->makeCompanyWithCenter('Chaitanya', 'Default Name Center');
        $owner = $this->makeUser('owner-group-default@test.com');
        $owner->forceFill(['main_center_id' => $center->centerID])->save();
        $member = $this->makeUser('member-group-default@test.com', 'Doctor');

        $this->login($owner);

        $first = $this->postJson('/api/messenger/conversations/groups', [
            'title' => '',
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');
        $this->assertSame('Chaitanya - Group 1', $first['title']);

        $second = $this->postJson('/api/messenger/conversations/groups', [
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');
        $this->assertSame('Chaitanya - Group 2', $second['title']);

        $named = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'Custom group name',
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');
        $this->assertSame('Custom group name', $named['title']);

        $third = $this->postJson('/api/messenger/conversations/groups', [
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');
        $this->assertSame('Chaitanya - Group 4', $third['title']);
    }

    public function test_group_creation_and_member_addition_create_system_events_for_other_members(): void
    {
        $owner = $this->makeUser('owner-system-events@test.com');
        $member = $this->makeUser('member-system-events@test.com', 'Doctor');
        $late = $this->makeUser('late-system-events@test.com', 'Doctor');

        $this->login($owner);

        $group = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'System events group',
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('messenger_messages', [
            'conversation_id' => $group['id'],
            'type' => 'system',
            'body' => "{$owner->name} created the group.",
        ]);

        $memberState = DB::table('messenger_read_states')
            ->where('conversation_id', $group['id'])
            ->where('app_user_id', $member->id)
            ->first();
        $this->assertSame(1, (int) $memberState->unread_count);

        $this->postJson("/api/messenger/conversations/{$group['id']}/participants", [
            'user_ids' => [$late->id],
        ])->assertCreated();

        $this->assertDatabaseHas('messenger_messages', [
            'conversation_id' => $group['id'],
            'type' => 'system',
            'body' => "{$owner->name} added {$late->name} to the group.",
        ]);

        $lateState = DB::table('messenger_read_states')
            ->where('conversation_id', $group['id'])
            ->where('app_user_id', $late->id)
            ->first();
        $this->assertSame(1, (int) $lateState->unread_count);
    }

    public function test_user_profile_updates_broadcast_on_the_authenticated_user_channel(): void
    {
        $event = new UserProfileUpdated([5, 6], ['id' => 5, 'name' => 'Updated']);

        $channels = collect($event->broadcastOn())
            ->map(static fn ($channel): string => $channel->name)
            ->all();

        $this->assertSame(['private-user.5', 'private-user.6'], $channels);
    }

    public function test_default_group_names_are_numbered_separately_per_company(): void
    {
        $centerA = $this->makeCompanyWithCenter('Alpha', 'Alpha Center');
        $centerB = $this->makeCompanyWithCenter('Beta', 'Beta Center');

        $ownerA = $this->makeUser('owner-company-a@test.com');
        $ownerA->forceFill(['main_center_id' => $centerA->centerID])->save();
        $ownerB = $this->makeUser('owner-company-b@test.com');
        $ownerB->forceFill(['main_center_id' => $centerB->centerID])->save();

        $this->login($ownerA);
        $firstA = $this->postJson('/api/messenger/conversations/groups', [])
            ->assertCreated()->json('data');
        $this->assertSame('Alpha - Group 1', $firstA['title']);

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($ownerB);
        $firstB = $this->postJson('/api/messenger/conversations/groups', [])
            ->assertCreated()->json('data');
        $this->assertSame('Beta - Group 1', $firstB['title']);

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($ownerA);
        $secondA = $this->postJson('/api/messenger/conversations/groups', [])
            ->assertCreated()->json('data');
        $this->assertSame('Alpha - Group 2', $secondA['title']);
    }

    public function test_unauthorized_user_cannot_access_other_conversation(): void
    {
        $admin = $this->makeUser('admin-ua@test.com');
        $other = $this->makeUser('doctor-ua@test.com', 'Doctor');
        $intruder = $this->makeUser('intruder@test.com', 'Doctor');

        $this->login($admin);
        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $other->id])
            ->assertCreated()->json('data.id');

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($intruder);

        $this->getJson("/api/messenger/conversations/{$dm}")->assertForbidden();
        $this->getJson("/api/messenger/conversations/{$dm}/messages")->assertForbidden();
    }

    public function test_attachment_upload_download_and_delete_requires_membership(): void
    {
        Storage::fake('messenger');
        config(['messenger.disk' => 'messenger']);

        $admin = $this->makeUser('admin-att@test.com');
        $other = $this->makeUser('doctor-att@test.com', 'Doctor');
        $intruder = $this->makeUser('intruder-att@test.com', 'Doctor');
        $this->login($admin);

        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $other->id])
            ->assertCreated()->json('data.id');

        $upload = $this->post('/api/messenger/attachments', [
            'conversation_id' => $dm,
            'file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])->assertCreated()->json('data');

        $this->assertStringContainsString('/api/messenger/attachments/', $upload['download_url']);

        $this->get($upload['download_url'])->assertOk();

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($intruder);
        $this->get($upload['download_url'])->assertForbidden();
    }

    public function test_saved_conversation_is_per_user(): void
    {
        $admin = $this->makeUser('admin-saved@test.com');
        $this->login($admin);

        $first = $this->postJson('/api/messenger/conversations/saved')->assertCreated()->json('data.id');
        $second = $this->postJson('/api/messenger/conversations/saved')->assertCreated()->json('data.id');

        $this->assertSame($first, $second);
    }

    public function test_edited_flag_only_set_after_real_edit(): void
    {
        $admin = $this->makeUser('admin-edit@test.com');
        $other = $this->makeUser('doctor-edit@test.com', 'Doctor');
        $this->login($admin);

        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $other->id])->assertCreated()->json('data.id');
        $message = $this->postJson("/api/messenger/conversations/{$dm}/messages", ['body' => 'Original'])->assertCreated()->json('data');

        $this->assertNull($message['edited_at']);
        $this->assertFalse($message['is_edited']);

        $this->getJson("/api/messenger/conversations/{$dm}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.is_edited', false)
            ->assertJsonPath('data.0.edited_at', null);

        $edited = $this->putJson("/api/messenger/messages/{$message['id']}", [
            'body' => 'Updated',
            'version' => $message['version'],
        ])->assertOk()->json('data');

        $this->assertTrue($edited['is_edited']);
        $this->assertNotNull($edited['edited_at']);
        $this->assertSame('Updated', $edited['body']);
    }

    public function test_message_pinning_is_shared_and_unpin_clears_state(): void
    {
        $admin = $this->makeUser('admin-pin@test.com');
        $other = $this->makeUser('doctor-pin@test.com', 'Doctor');
        $this->login($admin);

        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $other->id])->assertCreated()->json('data.id');
        $message = $this->postJson("/api/messenger/conversations/{$dm}/messages", ['body' => 'Pin me'])->assertCreated()->json('data');

        $this->postJson("/api/messenger/conversations/{$dm}/pins", ['message_id' => $message['id']])
            ->assertCreated()
            ->assertJsonPath('data.pinned_message_id', $message['id']);

        $show = $this->getJson("/api/messenger/conversations/{$dm}")->assertOk()->json('data');
        $this->assertSame($message['id'], $show['pinned_message_id']);
        $this->assertCount(1, $show['pinned_messages']);

        $this->deleteJson("/api/messenger/conversations/{$dm}/pins/{$message['id']}")
            ->assertOk()
            ->assertJsonPath('data.pinned_message_id', null);

        $showAfter = $this->getJson("/api/messenger/conversations/{$dm}")->assertOk()->json('data');
        $this->assertNull($showAfter['pinned_message_id']);
        $this->assertCount(0, $showAfter['pinned_messages']);
    }

    public function test_conversation_preferences_store_wallpaper_bubble_color_and_pin(): void
    {
        $admin = $this->makeUser('admin-pref@test.com');
        $other = $this->makeUser('doctor-pref@test.com', 'Doctor');
        $this->login($admin);

        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $other->id])->assertCreated()->json('data.id');

        $this->putJson('/api/messenger/preferences', [
            'conversation_id' => $dm,
            'preferences' => [
                'pinned' => true,
                'wallpaper' => 'mint',
                'bubble_color' => '#AABBCC',
            ],
        ])->assertOk();

        $show = $this->getJson("/api/messenger/conversations/{$dm}")->assertOk()->json('data');
        $this->assertTrue($show['is_pinned']);
        $this->assertSame('mint', $show['wallpaper']);
        $this->assertSame('#AABBCC', $show['bubble_color']);

        $this->putJson('/api/messenger/preferences', [
            'conversation_id' => $dm,
            'preferences' => ['bubble_color' => 'javascript:alert(1)'],
        ])->assertStatus(422);
    }

    public function test_regular_member_cannot_manage_group_or_mention_non_members(): void
    {
        $owner = $this->makeUser('owner-guard@test.com');
        $member = $this->makeUser('member-guard@test.com', 'Doctor');
        $outsider = $this->makeUser('outsider-guard@test.com', 'Doctor');

        $this->login($owner);
        $group = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'Guarded group',
            'description' => 'Members only',
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');

        $groupId = $group['id'];
        $memberParticipantId = collect($group['participants'])->firstWhere('user_id', $member->id)['id'];

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($member);

        $show = $this->getJson("/api/messenger/conversations/{$groupId}")->assertOk()->json('data');
        $this->assertFalse($show['can_manage']);
        $this->assertSame('member', $show['role']);
        $this->assertSame('Guarded group', $show['title']);
        $this->assertSame('Members only', $show['description']);
        $this->assertCount(2, $show['participants']);
        $this->assertCount(1, $show['admins']);

        $this->patchJson("/api/messenger/conversations/{$groupId}", [
            'title' => 'Hijacked',
            'description' => 'Hijacked',
            'group_wallpaper' => 'sky',
        ])->assertForbidden();

        $this->postJson("/api/messenger/conversations/{$groupId}/participants", [
            'user_ids' => [$outsider->id],
        ])->assertForbidden();

        $this->patchJson("/api/messenger/conversations/{$groupId}/participants/{$memberParticipantId}", [
            'role' => 'admin',
        ])->assertForbidden();

        $this->deleteJson("/api/messenger/conversations/{$groupId}/participants/{$memberParticipantId}")
            ->assertForbidden();

        $this->postJson("/api/messenger/conversations/{$groupId}/messages", [
            'body' => 'Hello @all',
            'mentions' => [['all' => true]],
        ])->assertStatus(422);

        $this->postJson("/api/messenger/conversations/{$groupId}/messages", [
            'body' => 'Hello @'.$outsider->name,
            'mentions' => [[
                'user_id' => $outsider->id,
                'name' => $outsider->name,
                'user_name' => $outsider->user_name,
            ]],
        ])->assertStatus(422);
    }

    public function test_admin_can_manage_group_details_wallpaper_and_roles(): void
    {
        $owner = $this->makeUser('owner-manage@test.com');
        $member = $this->makeUser('member-manage@test.com', 'Doctor');
        $outsider = $this->makeUser('outsider-manage@test.com', 'Doctor');

        $this->login($owner);
        $group = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'Original title',
            'description' => 'Original description',
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');

        $groupId = $group['id'];
        $memberParticipantId = collect($group['participants'])->firstWhere('user_id', $member->id)['id'];

        $updated = $this->patchJson("/api/messenger/conversations/{$groupId}", [
            'title' => 'Renamed group',
            'description' => 'Updated description',
            'group_wallpaper' => 'sky',
        ])->assertOk()->json('data');

        $this->assertSame('Renamed group', $updated['title']);
        $this->assertSame('Updated description', $updated['description']);
        $this->assertSame('sky', $updated['group_wallpaper']);
        $this->assertTrue($updated['can_manage']);
        $this->assertNotNull($updated['created_by_user']);

        $this->postJson("/api/messenger/conversations/{$groupId}/participants", [
            'user_ids' => [$outsider->id],
            'role' => 'member',
        ])->assertCreated();

        $this->patchJson("/api/messenger/conversations/{$groupId}/participants/{$memberParticipantId}", [
            'role' => 'admin',
        ])->assertOk()->assertJsonPath('data.role', 'admin');

        $show = $this->getJson("/api/messenger/conversations/{$groupId}")->assertOk()->json('data');
        $this->assertCount(3, $show['participants']);
        $this->assertCount(2, $show['admins']);
        $this->assertSame('sky', $show['group_wallpaper']);

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($member);

        $memberView = $this->getJson("/api/messenger/conversations/{$groupId}")->assertOk()->json('data');
        $this->assertTrue($memberView['can_manage']);
        $this->assertSame('sky', $memberView['group_wallpaper']);

        $this->putJson('/api/messenger/preferences', [
            'conversation_id' => $groupId,
            'preferences' => ['wallpaper' => 'mint'],
        ])->assertOk();

        $memberView = $this->getJson("/api/messenger/conversations/{$groupId}")->assertOk()->json('data');
        $this->assertSame('mint', $memberView['wallpaper']);
        $this->assertSame('sky', $memberView['group_wallpaper']);
    }

    public function test_group_owner_can_upload_group_avatar(): void
    {
        Storage::fake('messenger');
        config(['messenger.disk' => 'messenger']);

        $owner = $this->makeUser('owner-avatar@test.com');
        $this->login($owner);

        $group = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'Avatar group',
        ])->assertCreated()->json('data');

        $updated = $this->post("/api/messenger/conversations/{$group['id']}/avatar", [
            'avatar' => UploadedFile::fake()->image('group.png', 64, 64),
        ])->assertOk()->json('data');

        $this->assertNotNull($updated['avatar_url']);
        $this->get($updated['avatar_url'])->assertOk();
    }

    public function test_group_avatar_upload_succeeds_when_broadcast_fails(): void
    {
        Storage::fake('messenger');
        config(['messenger.disk' => 'messenger']);

        $owner = $this->makeUser('owner-avatar-broadcast@test.com');
        $this->login($owner);

        $group = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'Broadcast failure group',
        ])->assertCreated()->json('data');

        Event::listen(ConversationUpdated::class, static function (): void {
            throw new RuntimeException('Broadcast driver unavailable.');
        });

        $updated = $this->post("/api/messenger/conversations/{$group['id']}/avatar", [
            'avatar' => UploadedFile::fake()->image('group.png', 64, 64),
        ])->assertOk()->json('data');

        $this->assertNotNull($updated['avatar_url']);
        $this->assertNotNull(MessengerConversation::query()->findOrFail($group['id'])->avatar_path);
    }

    public function test_group_owner_can_add_members_with_picker_payload(): void
    {
        $owner = $this->makeUser('owner-add-picker@test.com');
        $member = $this->makeUser('member-add-picker@test.com', 'Doctor');
        $this->login($owner);

        $group = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'Picker group',
        ])->assertCreated()->json('data');

        $this->postJson("/api/messenger/conversations/{$group['id']}/participants", [
            'user_ids' => [(string) $member->id],
        ])->assertCreated();

        $show = $this->getJson("/api/messenger/conversations/{$group['id']}")->assertOk()->json('data');
        $this->assertCount(2, $show['participants']);
        $this->assertSame($member->id, (int) $show['participants'][1]['user_id']);
    }

    public function test_mention_notification_contains_group_context_and_is_deduplicated(): void
    {
        $owner = $this->makeUser('owner-notify@test.com');
        $member = $this->makeUser('member-notify@test.com', 'Doctor');

        $this->login($owner);
        $group = $this->postJson('/api/messenger/conversations/groups', [
            'title' => 'Notify group',
            'participant_ids' => [$member->id],
        ])->assertCreated()->json('data');

        $message = $this->postJson("/api/messenger/conversations/{$group['id']}/messages", [
            'body' => 'Hello @all, check this',
            'mentions' => [['all' => true]],
        ])->assertCreated()->json('data');

        NotifyMessageRecipients::dispatch((int) $message['id'], (int) $owner->id);

        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($member);

        $notifications = $this->getJson('/api/messenger/notifications')->assertOk()->json('data');

        $this->assertCount(1, $notifications);
        $this->assertSame('mention', $notifications[0]['type']);
        $this->assertSame('Notify group', $notifications[0]['conversation_title']);
        $this->assertSame($owner->name, $notifications[0]['sender_name']);
        $this->assertSame((int) $message['id'], (int) $notifications[0]['message_id']);
        $this->assertStringContainsString('check this', $notifications[0]['message_preview']);
    }

    public function test_presence_reflects_activity_idle_offline_and_dnd(): void
    {
        $viewer = $this->makeUser('presence-viewer@test.com');
        $online = $this->makeUser('presence-online@test.com', 'Doctor');
        $idle = $this->makeUser('presence-idle@test.com', 'Doctor');
        $offline = $this->makeUser('presence-offline@test.com', 'Doctor');
        $busy = $this->makeUser('presence-busy@test.com', 'Doctor');

        $this->login($viewer);
        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $online->id])
            ->assertCreated()
            ->json('data');
        $this->postJson('/api/auth/logout')->assertOk();

        $this->login($busy);
        $this->putJson('/api/messenger/preferences', [
            'preferences' => ['presence_status' => 'busy'],
        ])->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();
        $this->login($viewer);

        $now = now();
        DB::table('users')->where('id', $online->id)->update(['last_login_at' => $now]);
        DB::table('users')->where('id', $idle->id)->update(['last_login_at' => $now->copy()->subMinutes(30)]);
        DB::table('users')->where('id', $busy->id)->update(['last_login_at' => $now]);
        DB::table('users')->where('id', $offline->id)->update(['last_login_at' => $now->copy()->subDay()]);

        DB::table('sessions')->insert([
            [
                'id' => 'presence-online-session',
                'user_id' => $online->id,
                'payload' => 'test',
                'last_activity' => $now->timestamp,
            ],
            [
                'id' => 'presence-idle-session',
                'user_id' => $idle->id,
                'payload' => 'test',
                'last_activity' => $now->copy()->subMinutes(30)->timestamp,
            ],
            [
                'id' => 'presence-busy-session',
                'user_id' => $busy->id,
                'payload' => 'test',
                'last_activity' => $now->timestamp,
            ],
        ]);

        $show = $this->getJson("/api/messenger/conversations/{$dm['id']}")->assertOk()->json('data');
        $this->assertSame('online', $show['avatar_user']['status']);

        $presence = $this->getJson('/api/messenger/presence?'.http_build_query([
            'user_ids' => [$online->id, $idle->id, $offline->id, $busy->id],
        ]))->assertOk()->json('data');

        $this->assertSame('online', $presence[(string) $online->id]['status']);
        $this->assertSame('idle', $presence[(string) $idle->id]['status']);
        $this->assertSame('offline', $presence[(string) $offline->id]['status']);
        $this->assertSame('busy', $presence[(string) $busy->id]['status']);
    }

    public function test_conversation_list_includes_the_other_users_avatar(): void
    {
        Storage::fake('public');

        $viewer = $this->makeUser('list-avatar-viewer@test.com');
        $other = $this->makeUser('list-avatar-other@test.com', 'Doctor');

        $other->forceFill(['avatar_path' => 'avatars/users/'.$other->id.'/photo.png'])->save();
        Storage::disk('public')->put($other->avatar_path, 'avatar-bytes');

        $this->login($viewer);
        $dm = $this->postJson('/api/messenger/conversations/dm', ['user_id' => $other->id])
            ->assertCreated()
            ->json('data');

        $list = $this->getJson('/api/messenger/conversations')->assertOk()->json('data');
        $item = collect($list)->firstWhere('id', $dm['id']);

        $this->assertNotNull($item);
        $this->assertSame($other->fresh()->avatar_url, $item['avatar_user']['avatar_url']);
    }
}

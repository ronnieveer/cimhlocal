<?php

namespace App\Services\Messenger;

use App\Events\Messenger\MessengerPresenceUpdated;
use App\Events\Messenger\PreferenceUpdated;
use App\Models\MessengerConversation;
use App\Models\MessengerUserPreference;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class MessengerPreferenceService
{
    /**
     * Group-wide wallpaper is a conversation preference shared by every member.
     * It is stored against the reserved user id 0 so no member owns it; personal
     * wallpaper preferences (keyed by the real user id) always take precedence.
     */
    public const GROUP_SETTING_USER_ID = 0;

    public const GROUP_WALLPAPER_KEY = 'group_wallpaper';

    private const ALLOWED_KEYS = [
        'muted',
        'desktop_alerts',
        'compact_view',
        'pinned',
        'wallpaper',
        'bubble_color',
        MessengerPresenceService::PRESENCE_STATUS_KEY,
    ];

    public function __construct(
        private readonly MessengerAccessService $access,
        private readonly MessengerAuditService $audit,
        private readonly MessengerPresenceService $presence,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function get(User $user): array
    {
        $preferences = MessengerUserPreference::query()
            ->where('app_user_id', $user->id)
            ->orderBy('conversation_id')
            ->get();

        $global = [];
        $conversations = [];

        foreach ($preferences as $pref) {
            $key = $pref->preference_key;
            if (! in_array($key, self::ALLOWED_KEYS, true)) {
                continue;
            }
            if ((int) $pref->conversation_id === 0) {
                $global[$key] = $pref->value;
            } else {
                $conversations[(int) $pref->conversation_id][$key] = $pref->value;
            }
        }

        return [
            'global' => $global,
            'conversations' => $conversations,
        ];
    }

    /**
     * @param  array<string, mixed>  $preferences
     * @return array<string, mixed>
     */
    public function update(User $user, ?int $conversationId, array $preferences): array
    {
        $conversationId = $conversationId ?: 0;

        if ($conversationId !== 0) {
            $conversation = MessengerConversation::query()->findOrFail($conversationId);
            $this->access->assertConversationAccessible($user, $conversation);
        }

        foreach ($preferences as $key => $value) {
            if (! in_array($key, self::ALLOWED_KEYS, true)) {
                throw ValidationException::withMessages(['preferences' => "Invalid preference key: {$key}."]);
            }

            MessengerUserPreference::updateOrCreate(
                [
                    'app_user_id' => $user->id,
                    'conversation_id' => $conversationId,
                    'preference_key' => $key,
                ],
                [
                    'value' => $value,
                ],
            );
        }

        $this->audit->log($user, 'messenger.preferences.updated', 'success', 'preference', $conversationId ?: null, null, [
            'conversation_id' => $conversationId,
            'keys' => array_keys($preferences),
        ]);

        if ($conversationId !== 0 && class_exists(PreferenceUpdated::class)) {
            event(new PreferenceUpdated((int) $user->id, [
                'conversation_id' => $conversationId,
                'preferences' => $preferences,
            ]));
        }

        if ($conversationId === 0 && array_key_exists(MessengerPresenceService::PRESENCE_STATUS_KEY, $preferences)) {
            $details = $this->presence->detailsFor([$user->id])[(int) $user->id] ?? ['status' => 'offline'];
            event(new MessengerPresenceUpdated((int) $user->id, $details));
        }

        return $this->get($user);
    }

    /**
     * @param  array<int, int>  $conversationIds
     * @return array<int, string>
     */
    public function groupWallpapersFor(array $conversationIds): array
    {
        if ($conversationIds === []) {
            return [];
        }

        return MessengerUserPreference::query()
            ->where('app_user_id', self::GROUP_SETTING_USER_ID)
            ->where('preference_key', self::GROUP_WALLPAPER_KEY)
            ->whereIn('conversation_id', $conversationIds)
            ->get()
            ->mapWithKeys(fn (MessengerUserPreference $preference): array => [
                (int) $preference->conversation_id => (string) $preference->value,
            ])
            ->all();
    }

    public function groupWallpaper(int $conversationId): ?string
    {
        $value = MessengerUserPreference::query()
            ->where('app_user_id', self::GROUP_SETTING_USER_ID)
            ->where('conversation_id', $conversationId)
            ->where('preference_key', self::GROUP_WALLPAPER_KEY)
            ->value('value');

        return $value === null || $value === '' ? null : (string) $value;
    }

    public function setGroupWallpaper(User $user, MessengerConversation $conversation, ?string $wallpaper): void
    {
        if ($conversation->type !== 'group') {
            throw ValidationException::withMessages(['group_wallpaper' => 'Only group conversations have a group wallpaper.']);
        }

        $this->access->assertCanManageConversation($user, $conversation);

        if ($wallpaper === null || $wallpaper === '') {
            MessengerUserPreference::query()
                ->where('app_user_id', self::GROUP_SETTING_USER_ID)
                ->where('conversation_id', $conversation->id)
                ->where('preference_key', self::GROUP_WALLPAPER_KEY)
                ->delete();
        } else {
            MessengerUserPreference::updateOrCreate(
                [
                    'app_user_id' => self::GROUP_SETTING_USER_ID,
                    'conversation_id' => $conversation->id,
                    'preference_key' => self::GROUP_WALLPAPER_KEY,
                ],
                ['value' => $wallpaper],
            );
        }

        $this->audit->log($user, 'messenger.conversation.wallpaper_updated', 'success', 'conversation', $conversation->id, null, [
            'group_wallpaper' => $wallpaper,
        ]);
    }
}

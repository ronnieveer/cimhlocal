<?php

namespace App\Services\Messenger;

use App\Models\MessengerUserPreference;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MessengerPresenceService
{
    public const IDLE_AFTER_MINUTES = 20;

    public const PRESENCE_STATUS_KEY = 'presence_status';

    /**
     * Resolve chat presence from the last session activity, today's login time,
     * and the user's explicitly selected status.
     *
     * @param  array<int|string>  $userIds
     * @return array<int, string>
     */
    public function statusesFor(array $userIds): array
    {
        return collect($this->detailsFor($userIds))
            ->map(fn (array $details): string => $details['status'])
            ->all();
    }

    /**
     * @param  array<int|string>  $userIds
     * @return array<int, array{status: string, presence_last_activity_at: ?string, presence_selected_status: ?string}>
     */
    public function detailsFor(array $userIds): array
    {
        $ids = collect($userIds)
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return [];
        }

        $users = User::query()
            ->whereIn('id', $ids)
            ->get(['id', 'status', 'last_login_at']);

        $sessions = DB::table('sessions')
            ->whereIn('user_id', $ids)
            ->select('user_id', DB::raw('MAX(last_activity) as last_activity'))
            ->groupBy('user_id')
            ->pluck('last_activity', 'user_id');

        $selectedStatuses = MessengerUserPreference::query()
            ->whereIn('app_user_id', $ids)
            ->where('conversation_id', 0)
            ->where('preference_key', self::PRESENCE_STATUS_KEY)
            ->pluck('value', 'app_user_id');

        $now = now();
        $startOfToday = $now->copy()->startOfDay();
        $idleThreshold = $now->copy()->subMinutes(self::IDLE_AFTER_MINUTES);

        return $users->mapWithKeys(function (User $user) use ($sessions, $selectedStatuses, $startOfToday, $idleThreshold): array {
            $sessionActivity = $sessions->has($user->id)
                ? Carbon::createFromTimestamp((int) $sessions->get($user->id))
                : null;
            $lastLogin = $user->last_login_at ? Carbon::parse($user->last_login_at) : null;
            $latestActivity = $this->latestActivity($sessionActivity, $lastLogin);
            $selected = $selectedStatuses->has($user->id)
                ? strtolower((string) $selectedStatuses->get($user->id))
                : null;

            $details = [
                'status' => 'offline',
                'presence_last_activity_at' => $latestActivity?->toJSON(),
                'presence_selected_status' => $selected,
            ];

            if ((int) $user->status !== 1 || $latestActivity === null || $latestActivity->lt($startOfToday)) {
                return [(int) $user->id => $details];
            }

            if (in_array($selected, ['busy', 'dnd', 'do_not_disturb'], true)) {
                $details['status'] = 'busy';

                return [(int) $user->id => $details];
            }

            $details['status'] = $latestActivity->gte($idleThreshold) ? 'online' : 'idle';

            return [(int) $user->id => $details];
        })->all();
    }

    private function latestActivity(?Carbon $sessionActivity, ?Carbon $lastLogin): ?Carbon
    {
        if ($sessionActivity === null) {
            return $lastLogin;
        }

        if ($lastLogin === null) {
            return $sessionActivity;
        }

        return $sessionActivity->gte($lastLogin) ? $sessionActivity : $lastLogin;
    }
}

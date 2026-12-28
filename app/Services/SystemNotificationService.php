<?php

namespace App\Services;

use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class SystemNotificationService
{
    public function list(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);

        return SystemNotification::query()
            ->where('user_id', (int) $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Deliver a system notification to one user or many. Application modules
     * (tasks, reminders, scheduled activity, maintenance) should call this
     * service instead of writing notification rows directly.
     *
     * @param  User|int|iterable<int|User>  $recipients
     */
    public function send(
        User|int|iterable $recipients,
        string $type,
        string $title,
        ?string $message = null,
        ?string $actionUrl = null,
    ): int {
        $recipientIds = $this->recipientIds($recipients);

        if ($recipientIds === []) {
            return 0;
        }

        $now = now();

        $rows = array_map(static fn (int $userId): array => [
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $recipientIds);

        return SystemNotification::query()->insert($rows);
    }

    public function markRead(User $user, SystemNotification $notification): SystemNotification
    {
        $this->assertOwnedBy($user, $notification);

        if (! $notification->isRead()) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->fresh();
    }

    public function markUnread(User $user, SystemNotification $notification): SystemNotification
    {
        $this->assertOwnedBy($user, $notification);

        if ($notification->isRead()) {
            $notification->update(['read_at' => null]);
        }

        return $notification->fresh();
    }

    public function markAllRead(User $user): int
    {
        return SystemNotification::query()
            ->where('user_id', (int) $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }

    private function assertOwnedBy(User $user, SystemNotification $notification): void
    {
        if ((int) $notification->user_id !== (int) $user->id) {
            throw ValidationException::withMessages(['notification' => 'Notification not found.']);
        }
    }

    /**
     * @param  User|int|iterable<int|User>  $recipients
     * @return array<int, int>
     */
    private function recipientIds(User|int|iterable $recipients): array
    {
        if ($recipients instanceof User) {
            return [(int) $recipients->id];
        }

        if (is_int($recipients)) {
            return $recipients > 0 ? [$recipients] : [];
        }

        return Collection::make($recipients)
            ->map(static fn (mixed $recipient): int => $recipient instanceof User
                ? (int) $recipient->id
                : (int) $recipient)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }
}

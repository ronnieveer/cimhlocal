<?php

use App\Models\MessengerConversation;
use App\Models\MessengerParticipant;
use App\Services\Messenger\MessengerPresenceService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('user.{id}', function ($user, int $id): bool {
    return (int) $user->id === $id && (int) ($user->status ?? 0) === 1;
});

Broadcast::channel('conversation.{conversationId}', function ($user, int $conversationId): bool {
    if ((int) ($user->status ?? 0) !== 1) {
        return false;
    }

    $conversation = MessengerConversation::query()
        ->whereKey($conversationId)
        ->where('status', MessengerConversation::STATUS_ACTIVE)
        ->exists();

    if (! $conversation) {
        return false;
    }

    return MessengerParticipant::query()
        ->where('conversation_id', $conversationId)
        ->where('app_user_id', (int) $user->id)
        ->where('status', MessengerParticipant::STATUS_ACTIVE)
        ->exists();
});

Broadcast::channel('messenger', function ($user): array|bool {
    if ((int) ($user->status ?? 0) !== 1) {
        return false;
    }

    $details = app(MessengerPresenceService::class)
        ->detailsFor([$user->id])[(int) $user->id] ?? ['status' => 'offline'];

    return [
        'id' => (int) $user->id,
        'name' => (string) ($user->name ?? ''),
        ...$details,
    ];
});

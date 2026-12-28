<?php

namespace App\Http\Controllers\Api;

use App\Events\Messenger\MessengerPresenceUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messenger\MessengerAddParticipantsRequest;
use App\Http\Requests\Messenger\MessengerEditMessageRequest;
use App\Http\Requests\Messenger\MessengerForwardMessageRequest;
use App\Http\Requests\Messenger\MessengerMarkReadRequest;
use App\Http\Requests\Messenger\MessengerPinRequest;
use App\Http\Requests\Messenger\MessengerPresenceRequest;
use App\Http\Requests\Messenger\MessengerReactionRequest;
use App\Http\Requests\Messenger\MessengerRetentionPolicyRequest;
use App\Http\Requests\Messenger\MessengerSearchRequest;
use App\Http\Requests\Messenger\MessengerSendMessageRequest;
use App\Http\Requests\Messenger\MessengerStoreDmRequest;
use App\Http\Requests\Messenger\MessengerStoreGroupRequest;
use App\Http\Requests\Messenger\MessengerStoreTicketRequest;
use App\Http\Requests\Messenger\MessengerUpdateConversationRequest;
use App\Http\Requests\Messenger\MessengerUpdateParticipantRequest;
use App\Http\Requests\Messenger\MessengerUpdatePreferencesRequest;
use App\Http\Requests\Messenger\MessengerUploadAttachmentRequest;
use App\Http\Requests\Messenger\MessengerUploadAvatarRequest;
use App\Models\MessengerAttachment;
use App\Models\MessengerConversation;
use App\Models\MessengerMessage;
use App\Models\MessengerNotification;
use App\Models\MessengerParticipant;
use App\Models\MessengerPinnedMessage;
use App\Models\MessengerRetentionPolicy;
use App\Models\User;
use App\Services\Messenger\MessengerAccessService;
use App\Services\Messenger\MessengerAttachmentService;
use App\Services\Messenger\MessengerConversationService;
use App\Services\Messenger\MessengerMessageService;
use App\Services\Messenger\MessengerNotificationService;
use App\Services\Messenger\MessengerParticipantService;
use App\Services\Messenger\MessengerPreferenceService;
use App\Services\Messenger\MessengerPresenceService;
use App\Services\Messenger\MessengerReadStateService;
use App\Services\Messenger\MessengerRetentionService;
use App\Services\Messenger\MessengerSearchService;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessengerController extends Controller
{
    public function __construct(
        private readonly MessengerConversationService $conversations,
        private readonly MessengerParticipantService $participants,
        private readonly MessengerMessageService $messages,
        private readonly MessengerAttachmentService $attachments,
        private readonly MessengerReadStateService $readStates,
        private readonly MessengerSearchService $search,
        private readonly MessengerNotificationService $notifications,
        private readonly MessengerPreferenceService $preferences,
        private readonly MessengerPresenceService $presence,
        private readonly MessengerRetentionService $retention,
        private readonly MessengerAccessService $access,
        private readonly PermissionService $permissions,
    ) {}

    public function config(Request $request): JsonResponse
    {
        $user = $request->user();
        $subject = (string) config('messenger.permissions.messenger', 'messenger');

        return response()->json([
            'data' => [
                'enabled' => (bool) config('messenger.enabled', true),
                'can_read' => $this->permissions->can($user, 'read', $subject),
                'can_create' => $this->permissions->can($user, 'create', $subject),
                'can_update' => $this->permissions->can($user, 'update', $subject),
                'can_delete' => $this->permissions->can($user, 'delete', $subject),
                'max_attachment_kb' => (int) config('messenger.max_attachment_kb', 10240),
                'max_message_length' => (int) config('messenger.max_message_length', 10000),
                'typing_throttle_seconds' => (int) config('messenger.typing_throttle_seconds', 2),
            ],
        ]);
    }

    public function indexUsers(Request $request): JsonResponse
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $limit = min(max((int) $request->query('limit', 20), 1), 100);

        $query = User::query()
            ->select(['id', 'name', 'email', 'user_name', 'avatar_path', 'updated_at'])
            ->where('id', '!=', $user->id)
            ->where('status', 1)
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('user_name', 'like', '%'.$search.'%');
            });
        }

        $users = $query->limit($limit)->get();
        $presence = $this->presence->detailsFor($users->pluck('id')->all());

        return response()->json([
            'data' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'user_name' => $u->user_name,
                'avatar_url' => $u->avatar_url ?? null,
                ...($presence[(int) $u->id] ?? [
                    'status' => 'offline',
                    'presence_last_activity_at' => null,
                    'presence_selected_status' => null,
                ]),
            ])->values()->all(),
            'meta' => ['limit' => $limit],
        ]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'in:dm,group,saved,ticket'],
            'status' => ['nullable', 'string', 'in:active,archived,deleted,0,1,2'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $statusMap = ['active' => 1, 'archived' => 2, 'deleted' => 0, '0' => 0, '1' => 1, '2' => 2];
        if (array_key_exists('status', $validated) && $validated['status'] !== null && $validated['status'] !== '') {
            $validated['status'] = $statusMap[(string) $validated['status']] ?? $validated['status'];
        }

        $paginator = $this->conversations->listForUser($request->user(), $validated);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function createDm(MessengerStoreDmRequest $request): JsonResponse
    {
        $conversation = $this->conversations->createDm($request->user(), (int) $request->validated('user_id'));

        return response()->json([
            'data' => $this->conversations->show($request->user(), $conversation),
        ], 201);
    }

    public function createGroup(MessengerStoreGroupRequest $request): JsonResponse
    {
        $conversation = $this->conversations->createGroup($request->user(), $request->validated());

        return response()->json([
            'data' => $this->conversations->show($request->user(), $conversation),
        ], 201);
    }

    public function createSaved(Request $request): JsonResponse
    {
        $conversation = $this->conversations->createSaved($request->user());

        return response()->json([
            'data' => $this->conversations->show($request->user(), $conversation),
        ], 201);
    }

    public function createTicketConversation(MessengerStoreTicketRequest $request): JsonResponse
    {
        $conversation = $this->conversations->createTicketConversation($request->user(), $request->validated());

        return response()->json([
            'data' => $this->conversations->show($request->user(), $conversation),
        ], 201);
    }

    public function showConversation(Request $request, MessengerConversation $conversation): JsonResponse
    {
        return response()->json([
            'data' => $this->conversations->show($request->user(), $conversation),
        ]);
    }

    public function updateConversation(MessengerUpdateConversationRequest $request, MessengerConversation $conversation): JsonResponse
    {
        $updated = $this->conversations->update($request->user(), $conversation, $request->validated());

        return response()->json([
            'data' => $this->conversations->show($request->user(), $updated),
        ]);
    }

    public function uploadConversationAvatar(MessengerUploadAvatarRequest $request, MessengerConversation $conversation): JsonResponse
    {
        $updated = $this->conversations->uploadAvatar($request->user(), $conversation, $request->file('avatar'));

        return response()->json([
            'data' => $this->conversations->show($request->user(), $updated),
        ]);
    }

    public function conversationAvatar(Request $request, MessengerConversation $conversation)
    {
        return $this->conversations->avatar($request->user(), $conversation);
    }

    public function archiveConversation(Request $request, MessengerConversation $conversation): JsonResponse
    {
        $updated = $this->conversations->archive($request->user(), $conversation);

        return response()->json(['data' => ['id' => $updated->id, 'status' => $updated->status]]);
    }

    public function restoreConversation(Request $request, MessengerConversation $conversation): JsonResponse
    {
        $updated = $this->conversations->restore($request->user(), $conversation);

        return response()->json(['data' => ['id' => $updated->id, 'status' => $updated->status]]);
    }

    public function destroyConversation(Request $request, MessengerConversation $conversation): JsonResponse
    {
        $this->conversations->tombstone($request->user(), $conversation);

        return response()->json(['data' => ['id' => $conversation->id, 'deleted' => true]]);
    }

    public function addParticipants(MessengerAddParticipantsRequest $request, MessengerConversation $conversation): JsonResponse
    {
        $result = $this->participants->addParticipants(
            $request->user(),
            $conversation,
            $request->validated('user_ids'),
            (string) ($request->validated('role') ?? 'member'),
        );

        return response()->json(['data' => $result], 201);
    }

    public function updateParticipant(MessengerUpdateParticipantRequest $request, MessengerConversation $conversation, MessengerParticipant $participant): JsonResponse
    {
        $updated = $this->participants->updateParticipant($request->user(), $conversation, $participant, $request->validated());

        return response()->json(['data' => [
            'id' => $updated->id,
            'user_id' => $updated->app_user_id,
            'role' => $updated->role,
            'status' => $updated->status,
            'left_at' => $updated->left_at,
        ]]);
    }

    public function removeParticipant(Request $request, MessengerConversation $conversation, MessengerParticipant $participant): JsonResponse
    {
        $this->participants->removeParticipant($request->user(), $conversation, $participant);

        return response()->json(['data' => ['id' => $participant->id, 'removed' => true]]);
    }

    public function leaveConversation(Request $request, MessengerConversation $conversation): JsonResponse
    {
        $this->participants->leave($request->user(), $conversation);

        return response()->json(['data' => ['conversation_id' => $conversation->id, 'left' => true]]);
    }

    public function messages(Request $request, MessengerConversation $conversation): JsonResponse
    {
        $validated = $request->validate([
            'before' => ['nullable', 'integer', 'min:1'],
            'after' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $result = $this->messages->list($request->user(), $conversation, $validated);

        return response()->json($result);
    }

    public function sendMessage(MessengerSendMessageRequest $request, MessengerConversation $conversation): JsonResponse
    {
        $message = $this->messages->send($request->user(), $conversation, $request->validated());

        return response()->json(['data' => $message], 201);
    }

    public function editMessage(MessengerEditMessageRequest $request, MessengerMessage $message): JsonResponse
    {
        $updated = $this->messages->edit($request->user(), $message, $request->validated());

        return response()->json(['data' => $updated]);
    }

    public function destroyMessage(Request $request, MessengerMessage $message): JsonResponse
    {
        $deleted = $this->messages->delete($request->user(), $message);

        return response()->json(['data' => $deleted]);
    }

    public function forwardMessage(MessengerForwardMessageRequest $request, MessengerMessage $message): JsonResponse
    {
        $result = $this->messages->forward($request->user(), $message, $request->validated('conversation_ids'));

        return response()->json(['data' => $result], 201);
    }

    public function toggleReaction(MessengerReactionRequest $request, MessengerMessage $message): JsonResponse
    {
        $result = $this->messages->toggleReaction($request->user(), $message, (string) $request->validated('emoji'));

        return response()->json(['data' => $result]);
    }

    public function pinMessage(MessengerPinRequest $request, MessengerConversation $conversation): JsonResponse
    {
        $user = $request->user();
        if ($conversation->type === 'group') {
            $this->access->assertCanManageConversation($user, $conversation);
        } else {
            $this->access->assertConversationAccessible($user, $conversation);
        }
        $messageId = (int) $request->validated('message_id');

        $message = MessengerMessage::query()
            ->where('id', $messageId)
            ->where('conversation_id', $conversation->id)
            ->firstOrFail();

        $pin = MessengerPinnedMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('message_id', $message->id)
            ->first();

        if (! $pin) {
            $pin = MessengerPinnedMessage::create([
                'conversation_id' => $conversation->id,
                'message_id' => $message->id,
                'app_user_id' => $user->id,
            ]);
        }

        $this->conversations->broadcastUpdate($conversation->fresh(), 'message_pinned');

        return response()->json([
            'data' => $this->conversations->show($user, $conversation),
            'pin' => ['id' => $pin->id, 'message_id' => $pin->message_id],
        ], 201);
    }

    public function unpinMessage(Request $request, MessengerConversation $conversation, MessengerMessage $message): JsonResponse
    {
        $user = $request->user();
        if ($conversation->type === 'group') {
            $this->access->assertCanManageConversation($user, $conversation);
        } else {
            $this->access->assertConversationAccessible($user, $conversation);
        }

        if ((int) $message->conversation_id !== (int) $conversation->id) {
            abort(404);
        }

        MessengerPinnedMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('message_id', $message->id)
            ->delete();

        $this->conversations->broadcastUpdate($conversation->fresh(), 'message_unpinned');

        return response()->json([
            'data' => $this->conversations->show($user, $conversation),
            'unpinned' => true,
            'message_id' => $message->id,
        ]);
    }

    public function readConversation(Request $request, MessengerConversation $conversation): JsonResponse
    {
        return response()->json(['data' => $this->readStates->show($request->user(), $conversation)]);
    }

    public function markRead(MessengerMarkReadRequest $request, MessengerConversation $conversation): JsonResponse
    {
        $result = $this->readStates->markRead($request->user(), $conversation, (int) $request->validated('last_read_message_id'));

        return response()->json(['data' => $result]);
    }

    public function typing(Request $request, MessengerConversation $conversation): JsonResponse
    {
        $this->readStates->typing($request->user(), $conversation);

        return response()->json(['data' => ['ok' => true]]);
    }

    public function uploadAttachment(MessengerUploadAttachmentRequest $request): JsonResponse
    {
        $conversation = MessengerConversation::query()->findOrFail((int) $request->validated('conversation_id'));
        $attachment = $this->attachments->upload($request->user(), $conversation, $request->file('file'));

        return response()->json(['data' => $attachment], 201);
    }

    public function downloadAttachment(Request $request, MessengerAttachment $attachment)
    {
        return $this->attachments->download($request->user(), $attachment);
    }

    public function deleteAttachment(Request $request, MessengerAttachment $attachment): JsonResponse
    {
        $this->attachments->delete($request->user(), $attachment);

        return response()->json(['data' => ['id' => $attachment->id, 'deleted' => true]]);
    }

    public function searchMessages(MessengerSearchRequest $request): JsonResponse
    {
        $paginator = $this->search->messages($request->user(), $request->validated());

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function searchAttachments(MessengerSearchRequest $request): JsonResponse
    {
        $paginator = $this->search->attachments($request->user(), $request->validated());

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $perPage = $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $paginator = $this->notifications->list($request->user(), $perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public function readNotification(Request $request, MessengerNotification $notification): JsonResponse
    {
        $updated = $this->notifications->markRead($request->user(), $notification);

        return response()->json(['data' => $updated]);
    }

    public function readAllNotifications(Request $request): JsonResponse
    {
        $count = $this->notifications->markAllRead($request->user());

        return response()->json(['data' => ['updated' => $count]]);
    }

    public function presence(MessengerPresenceRequest $request): JsonResponse
    {
        $userIds = array_map('intval', $request->validated('user_ids') ?? []);

        return response()->json([
            'data' => $this->presence->detailsFor($userIds),
        ]);
    }

    public function pingPresence(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $request->session()->put('messenger_presence_seen_at', now()->timestamp);

        $details = $this->presence->detailsFor([$userId])[$userId] ?? [
            'status' => 'offline',
            'presence_last_activity_at' => null,
            'presence_selected_status' => null,
        ];
        event(new MessengerPresenceUpdated($userId, $details));

        return response()->json([
            'data' => [
                'user_id' => $userId,
                ...$details,
            ],
        ]);
    }

    public function preferences(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->preferences->get($request->user())]);
    }

    public function updatePreferences(MessengerUpdatePreferencesRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $conversationId = isset($validated['conversation_id']) ? (int) $validated['conversation_id'] : null;
        $result = $this->preferences->update($request->user(), $conversationId, $validated['preferences']);

        return response()->json(['data' => $result]);
    }

    public function retentionPolicies(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->retention->list()]);
    }

    public function saveRetentionPolicy(MessengerRetentionPolicyRequest $request, ?MessengerRetentionPolicy $policy = null): JsonResponse
    {
        $saved = $this->retention->save($request->user(), $request->validated(), $policy);

        return response()->json(['data' => $saved], $policy ? 200 : 201);
    }

    public function deleteRetentionPolicy(Request $request, MessengerRetentionPolicy $policy): JsonResponse
    {
        $this->retention->delete($request->user(), $policy);

        return response()->json(['data' => ['id' => $policy->id, 'deleted' => true]]);
    }
}

<?php

namespace App\Services\AI;

use App\Models\AiAttachment;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

/**
 * Orchestrates one chat turn: conversation ownership, message persistence,
 * history truncation, provider call and audit logging. Everything is tied to
 * the authenticated user from the HTTP session - never to a client-supplied id.
 */
class AIService
{
    public function __construct(
        private readonly AIProviderInterface $provider,
        private readonly AiRequestRouter $router,
        private readonly GreetingHandler $greetings,
        private readonly AiResponseCache $responses,
        private readonly AiUsageTracker $usage,
        private readonly AiPromptRepository $prompts,
        private readonly AiContextBuilder $contextBuilder,
    ) {}

    public function isEnabled(): bool
    {
        return (bool) config('ai.enabled', false);
    }

    /**
     * @param  array{message: string, conversation_id?: int|null, attachment_tokens?: array<int, string>|null, page?: array{route?: string, page?: string, module?: string}|null}  $validated
     * @return array{conversation: AiConversation, userMessage: AiMessage, assistantMessage: AiMessage}
     */
    public function chat(User $user, array $validated): array
    {
        $startedAt = microtime(true);
        $message = $validated['message'];
        $conversationId = $validated['conversation_id'] ?? null;

        $conversation = $conversationId
            ? $this->ownedConversation($user, (int) $conversationId)
            : $this->createConversation($user, $message);

        $history = $this->contextBuilder->build($conversation);

        $userMessage = $this->storeMessage($conversation, $user, 'user', $message);

        $attachments = $this->resolveAttachments($user, $validated['attachment_tokens'] ?? []);
        $this->bindAttachments($userMessage, $conversation, $attachments);
        $userMessage->load('attachments');

        $page = $validated['page'] ?? null;
        $decision = $this->router->classify(
            $message,
            isset($page['module']) ? (string) $page['module'] : null,
            $attachments->isNotEmpty(),
        );

        $cacheStatus = 'miss';
        $usage = [];
        $errorType = null;
        $success = true;

        try {
            $greeting = $attachments->isEmpty() ? $this->greetings->reply($message) : null;

            if ($greeting !== null) {
                $answer = $greeting;
                $cacheStatus = 'greeting';
            } else {
                $context = new AIGenerationContext(
                    user: $user,
                    question: $this->withAttachmentReferences($message, $attachments),
                    history: $history,
                    page: $page,
                    attachments: $attachments,
                    route: $decision,
                );

                $result = $this->responses->remember(
                    $context->question,
                    $decision->type,
                    $this->provider->name(),
                    $this->modelName(),
                    (int) $user->id,
                    fn (): string => $this->provider->generate($context),
                );

                $answer = $result['answer'];
                $cacheStatus = $result['status'];

                if ($cacheStatus === 'miss' || $cacheStatus === 'semantic') {
                    $usage = $this->provider instanceof AiUsageAwareProvider ? $this->provider->lastUsage() : [];
                    $errorType = isset($usage['error_type']) && is_string($usage['error_type'])
                        ? $usage['error_type']
                        : null;
                }
            }
        } catch (Throwable $e) {
            Log::error('AI chat turn failed.', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            $answer = 'I’m sorry, something went wrong while preparing that answer. Please try again.';
            $cacheStatus = 'miss';
            $errorType = class_basename($e);
            $success = false;
        }

        $assistantMessage = $this->storeMessage($conversation, $user, 'assistant', $answer);

        $this->touchConversation($conversation);
        $this->usage->record(
            $user,
            (int) $conversation->id,
            $decision->type,
            $this->provider->name(),
            $this->modelName(),
            $this->prompts->version(),
            $cacheStatus,
            $usage,
            (int) round((microtime(true) - $startedAt) * 1000),
            $success,
            $errorType,
        );

        return [
            'conversation' => $conversation,
            'userMessage' => $userMessage,
            'assistantMessage' => $assistantMessage,
        ];
    }

    public function conversations(User $user): Collection
    {
        return AiConversation::query()
            ->where('user_id', $user->id)
            ->whereNull('archived_at')
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->get();
    }

    public function messages(User $user, AiConversation $conversation): Collection
    {
        $this->authorizeOwnership($user, $conversation);

        return $conversation->messages()->with('attachments')->get();
    }

    public function rename(User $user, AiConversation $conversation, string $title): AiConversation
    {
        $this->authorizeOwnership($user, $conversation);

        $conversation->update(['title' => Str::limit($title, 255)]);

        return $conversation->fresh();
    }

    public function togglePin(User $user, AiConversation $conversation): AiConversation
    {
        $this->authorizeOwnership($user, $conversation);

        $conversation->update(['is_pinned' => ! (bool) $conversation->is_pinned]);

        return $conversation->fresh();
    }

    public function archive(User $user, AiConversation $conversation): AiConversation
    {
        $this->authorizeOwnership($user, $conversation);

        $conversation->update(['archived_at' => now()]);

        return $conversation->fresh();
    }

    /**
     * Replace one of the user's own prompts and drop every response after it,
     * so the edited prompt becomes the new message tail of the conversation.
     *
     * @return Collection<int, AiMessage>
     */
    public function editMessage(User $user, AiMessage $message, string $content): Collection
    {
        $this->authorizeOwnership($user, $message->conversation);
        abort_unless((int) $message->user_id === (int) $user->id, 403, 'Not your message.');
        abort_unless($message->role === 'user', 422, 'Only your own prompts can be edited.');

        $message->update(['message' => $content]);

        $removed = $message->conversation->messages()
            ->where('id', '>', $message->id)
            ->get();

        $this->deleteAttachmentFiles(AiAttachment::query()->whereIn('ai_message_id', $removed->pluck('id'))->get());

        $message->conversation->messages()
            ->where('id', '>', $message->id)
            ->delete();

        return $message->conversation->messages()->with('attachments')->get();
    }

    public function destroy(User $user, AiConversation $conversation): void
    {
        $this->authorizeOwnership($user, $conversation);

        $attachments = AiAttachment::query()->where('ai_conversation_id', $conversation->id)->get();

        $conversation->delete();

        $this->deleteAttachmentFiles($attachments);
    }

    private function ownedConversation(User $user, int $conversationId): AiConversation
    {
        $conversation = AiConversation::where('user_id', $user->id)->find($conversationId);

        abort_unless($conversation !== null, 404, 'Conversation not found.');

        return $conversation;
    }

    private function authorizeOwnership(User $user, AiConversation $conversation): void
    {
        abort_unless((int) $conversation->user_id === (int) $user->id, 403, 'Not your conversation.');
    }

    private function createConversation(User $user, string $firstMessage): AiConversation
    {
        return AiConversation::create([
            'user_id' => $user->id,
            'title' => $this->makeTitle($firstMessage),
            'last_message_at' => now(),
        ]);
    }

    private function storeMessage(AiConversation $conversation, User $user, string $role, string $content): AiMessage
    {
        return AiMessage::create([
            'conversation_id' => $conversation->id,
            'user_id' => $user->id,
            'role' => $role,
            'message' => $content,
        ]);
    }

    public function storeAttachment(User $user, UploadedFile $file): AiAttachment
    {
        $this->purgeExpiredPending($user);

        $disk = (string) config('ai.storage_disk', 'local');
        $path = $file->store('ai/attachments/'.now()->format('Y/m'), ['disk' => $disk]);

        if ($path === false) {
            abort(500, 'Could not store the attachment.');
        }

        return AiAttachment::create([
            'user_id' => $user->id,
            'token' => Str::random(48),
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 190),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'expires_at' => now()->addHours((int) config('ai.attachments.pending_ttl_hours', 24)),
        ]);
    }

    /**
     * Claim the still-pending uploads the user selected for this message.
     *
     * @param  array<int, string>  $tokens
     */
    private function resolveAttachments(User $user, array $tokens): Collection
    {
        $tokens = array_values(array_unique(array_filter(array_map('strval', $tokens))));

        if ($tokens === []) {
            return new Collection;
        }

        $attachments = AiAttachment::query()
            ->where('user_id', $user->id)
            ->whereIn('token', $tokens)
            ->whereNull('ai_message_id')
            ->get();

        abort_if($attachments->count() !== count($tokens), 422, 'One or more attachments could not be found.');

        return $attachments;
    }

    private function bindAttachments(AiMessage $message, AiConversation $conversation, Collection $attachments): void
    {
        if ($attachments->isEmpty()) {
            return;
        }

        AiAttachment::query()->whereIn('id', $attachments->pluck('id'))->update([
            'ai_message_id' => $message->id,
            'ai_conversation_id' => $conversation->id,
            'expires_at' => null,
        ]);
    }

    private function withAttachmentReferences(string $content, Collection $attachments): string
    {
        if ($attachments->isEmpty()) {
            return $content;
        }

        $names = $attachments->pluck('original_name')->implode(', ');

        return trim($content)."\n\n[Attached files: {$names}]";
    }

    private function purgeExpiredPending(User $user): void
    {
        $stale = AiAttachment::query()
            ->where('user_id', $user->id)
            ->whereNull('ai_message_id')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        if ($stale->isNotEmpty()) {
            $this->deleteAttachmentFiles($stale);
            AiAttachment::query()->whereIn('id', $stale->pluck('id'))->delete();
        }
    }

    private function deleteAttachmentFiles(Collection $attachments): void
    {
        foreach ($attachments as $attachment) {
            if ($attachment->disk && $attachment->path) {
                Storage::disk($attachment->disk)->delete($attachment->path);
            }
        }
    }

    private function touchConversation(AiConversation $conversation): void
    {
        $conversation->update(['last_message_at' => now()]);
    }

    private function modelName(): string
    {
        return $this->provider->name() === 'local'
            ? (string) config('ai.local.model', 'offline-assistant')
            : (string) config('ai.model', 'offline-assistant');
    }

    private function makeTitle(string $message): string
    {
        $cleaned = trim((string) preg_replace('/\s+/u', ' ', $message));
        $words = array_slice(preg_split('/\s+/u', $cleaned) ?: [], 0, 6);
        $title = implode(' ', $words);

        if ($title === '') {
            $title = 'New Chat';
        }

        return Str::limit($title, 60);
    }
}

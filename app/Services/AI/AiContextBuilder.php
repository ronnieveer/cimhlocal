<?php

namespace App\Services\AI;

use App\Models\AiConversation;
use App\Models\AiMessage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Keeps the active model context small: a deterministic summary of older
 * turns plus the most recent messages. Summaries are computed, never stored,
 * and contain no raw records from unrelated modules.
 */
class AiContextBuilder
{
    /**
     * @return array<int, array{role: string, content: string}>
     */
    public function build(AiConversation $conversation): array
    {
        $limit = max(1, (int) config('ai.context_messages', 6));
        $sourceLimit = $limit + max(0, (int) config('ai.context_summary_source_messages', 20));

        $messages = AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->with('attachments')
            ->orderByDesc('id')
            ->limit($sourceLimit)
            ->get()
            ->sortBy('id')
            ->values();

        $summary = $this->summary($messages, $limit);

        $recent = $messages->slice(-$limit)->values()->map(fn (AiMessage $message): array => [
            'role' => $message->role === 'assistant' ? 'assistant' : 'user',
            'content' => $this->withAttachments($message),
        ])->all();

        return $summary === null ? $recent : array_merge([$summary], $recent);
    }

    /**
     * @param  Collection<int, AiMessage>  $messages
     * @return array{role: string, content: string}|null
     */
    private function summary($messages, int $limit): ?array
    {
        if ($messages->count() <= $limit) {
            return null;
        }

        $older = $messages->slice(0, $messages->count() - $limit)->values();
        $firstQuestion = $older->first(fn (AiMessage $message): bool => $message->role === 'user');

        $topic = $firstQuestion === null
            ? 'no user topic recorded'
            : Str::limit((string) preg_replace('/\s+/u', ' ', $firstQuestion->message), 120);

        return [
            'role' => 'assistant',
            'content' => sprintf('[Conversation context] %d earlier messages preceded this topic: %s.', $older->count(), $topic),
        ];
    }

    private function withAttachments(AiMessage $message): string
    {
        if ($message->relationLoaded('attachments') && $message->attachments->isNotEmpty()) {
            return trim($message->message)."\n\n[Attached files: ".$message->attachments->pluck('original_name')->implode(', ').']';
        }

        return $message->message;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\MessengerAttachment;
use App\Models\MessengerAuditLog;
use App\Models\MessengerConversation;
use App\Models\MessengerMessage;
use App\Models\MessengerMessageRevision;
use App\Models\MessengerRetentionPolicy;
use App\Services\Messenger\MessengerRetentionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MessengerPruneCommand extends Command
{
    protected $signature = 'messenger:prune {--dry-run : Report what would be pruned without deleting anything} {--chunk=100 : Chunk size for ID-based processing}';

    protected $description = 'Prune messenger records only when an admin-configured retention policy allows it';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $chunkSize = max(1, (int) $this->option('chunk'));

        $counts = $this->emptyCounts();
        $hasWork = false;

        $policies = MessengerRetentionPolicy::query()
            ->where(function ($query): void {
                $query->where('message_retention_days', '>', 0)
                    ->orWhere('attachment_retention_days', '>', 0)
                    ->orWhere('revision_retention_days', '>', 0);
            })
            ->get();

        foreach ($policies as $policy) {
            if ((bool) $policy->legal_hold) {
                continue;
            }

            $conversationIds = $this->conversationIdsForPolicy($policy);
            if ($conversationIds === []) {
                continue;
            }

            $hasWork = true;
            $counts['messages'] += $this->pruneMessages($policy, $conversationIds, $chunkSize, $dryRun);
            $counts['attachments'] += $this->pruneAttachments($policy, $conversationIds, $chunkSize, $dryRun);
            $counts['revisions'] += $this->pruneRevisions($policy, $conversationIds, $chunkSize, $dryRun);
        }

        $counts['messages'] += $this->pruneConversationRetentionMessages($chunkSize, $dryRun);
        $hasWork = $hasWork || $counts['messages'] > 0;

        if (! $hasWork) {
            $message = 'Messenger prune skipped: no positive retention policy configured (automatic deletion disabled by default).';
            $this->info($message);
            Log::info($message, ['dry_run' => $dryRun, 'counts' => $counts]);

            return self::SUCCESS;
        }

        $summary = 'Messenger prune completed.';
        $this->info($summary);
        $this->line(json_encode(['dry_run' => $dryRun, 'counts' => $counts], JSON_UNESCAPED_SLASHES));
        Log::info($summary, ['dry_run' => $dryRun, 'counts' => $counts]);

        return self::SUCCESS;
    }

    /**
     * @return array{messages:int,attachments:int,revisions:int}
     */
    private function emptyCounts(): array
    {
        return ['messages' => 0, 'attachments' => 0, 'revisions' => 0];
    }

    /**
     * @return array<int, int>
     */
    private function conversationIdsForPolicy(MessengerRetentionPolicy $policy): array
    {
        $query = MessengerConversation::query()->select(['id', 'type', 'status']);

        if ($policy->applies_to_type !== 'all') {
            $query->where('type', $policy->applies_to_type);
        }

        $ids = $query->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        if ($ids === []) {
            return [];
        }

        // Conversation-delete retention only applies to tombstoned conversations.
        if ((bool) $policy->delete_on_conversation_delete) {
            return MessengerConversation::query()
                ->whereIn('id', $ids)
                ->where('status', MessengerConversation::STATUS_DELETED)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $conversationIds
     */
    private function pruneMessages(MessengerRetentionPolicy $policy, array $conversationIds, int $chunkSize, bool $dryRun): int
    {
        $days = (int) $policy->message_retention_days;
        if ($days <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($days);
        $count = 0;

        MessengerMessage::query()
            ->select(['id', 'conversation_id'])
            ->whereIn('conversation_id', $conversationIds)
            ->where('type', MessengerMessage::TYPE_USER)
            ->where('status', '!=', MessengerMessage::STATUS_DELETED)
            ->where('createdDateTime', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById($chunkSize, function ($messages) use (&$count, $dryRun): void {
                foreach ($messages as $message) {
                    $count++;
                    if ($dryRun) {
                        continue;
                    }

                    DB::transaction(function () use ($message): void {
                        $attachments = MessengerAttachment::query()
                            ->where('message_id', $message->id)
                            ->where('status', '!=', MessengerAttachment::STATUS_DELETED)
                            ->get();

                        foreach ($attachments as $attachment) {
                            if ($attachment->storage_path) {
                                Storage::disk((string) config('messenger.disk', 'messenger'))->delete($attachment->storage_path);
                            }

                            $attachment->update([
                                'status' => MessengerAttachment::STATUS_DELETED,
                                'deleted_at' => now(),
                                'modifiedDateTime' => now(),
                            ]);
                        }

                        MessengerMessage::query()
                            ->whereKey($message->id)
                            ->update([
                                'status' => MessengerMessage::STATUS_DELETED,
                                'deleted_at' => now(),
                                'body' => null,
                                'search_vector' => null,
                                'mentions' => null,
                                'modifiedDateTime' => now(),
                            ]);

                        $this->writeAudit('messenger.message.pruned', 'messenger_messages', (string) $message->id, [
                            'conversation_id' => (int) $message->conversation_id,
                        ]);
                    });
                }
            });

        return $count;
    }

    private function pruneConversationRetentionMessages(int $chunkSize, bool $dryRun): int
    {
        $allowed = MessengerRetentionService::allowedMessageRetentionDays();
        $count = 0;

        MessengerConversation::query()
            ->select(['id', 'message_retention_days'])
            ->whereIn('message_retention_days', $allowed)
            ->orderBy('id')
            ->chunkById($chunkSize, function ($conversations) use (&$count, $chunkSize, $dryRun): void {
                foreach ($conversations as $conversation) {
                    $days = (int) $conversation->message_retention_days;
                    $cutoff = now()->subDays($days);

                    MessengerMessage::query()
                        ->select(['id', 'conversation_id'])
                        ->where('conversation_id', $conversation->id)
                        ->where('type', MessengerMessage::TYPE_USER)
                        ->where('status', '!=', MessengerMessage::STATUS_DELETED)
                        ->where('createdDateTime', '<=', $cutoff)
                        ->orderBy('id')
                        ->chunkById($chunkSize, function ($messages) use (&$count, $dryRun): void {
                            foreach ($messages as $message) {
                                $count++;
                                if ($dryRun) {
                                    continue;
                                }

                                DB::transaction(function () use ($message): void {
                                    $attachments = MessengerAttachment::query()
                                        ->where('message_id', $message->id)
                                        ->where('status', '!=', MessengerAttachment::STATUS_DELETED)
                                        ->get();

                                    foreach ($attachments as $attachment) {
                                        if ($attachment->storage_path) {
                                            Storage::disk((string) config('messenger.disk', 'messenger'))->delete($attachment->storage_path);
                                        }

                                        $attachment->update([
                                            'status' => MessengerAttachment::STATUS_DELETED,
                                            'deleted_at' => now(),
                                            'modifiedDateTime' => now(),
                                        ]);
                                    }

                                    MessengerMessage::query()
                                        ->whereKey($message->id)
                                        ->update([
                                            'status' => MessengerMessage::STATUS_DELETED,
                                            'deleted_at' => now(),
                                            'body' => null,
                                            'search_vector' => null,
                                            'mentions' => null,
                                            'modifiedDateTime' => now(),
                                        ]);

                                    $this->writeAudit('messenger.message.pruned', 'messenger_messages', (string) $message->id, [
                                        'conversation_id' => (int) $message->conversation_id,
                                        'reason' => 'conversation_retention',
                                    ]);
                                });
                            }
                        });
                }
            });

        return $count;
    }

    /**
     * @param  array<int, int>  $conversationIds
     */
    private function pruneAttachments(MessengerRetentionPolicy $policy, array $conversationIds, int $chunkSize, bool $dryRun): int
    {
        $days = (int) $policy->attachment_retention_days;
        if ($days <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($days);
        $count = 0;

        MessengerAttachment::query()
            ->select(['id', 'conversation_id', 'storage_disk', 'storage_path', 'status'])
            ->whereIn('conversation_id', $conversationIds)
            ->whereNotIn('status', [MessengerAttachment::STATUS_DELETED, MessengerAttachment::STATUS_MISSING])
            ->where('createdDateTime', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById($chunkSize, function ($attachments) use (&$count, $dryRun): void {
                foreach ($attachments as $attachment) {
                    $count++;
                    if ($dryRun) {
                        continue;
                    }

                    DB::transaction(function () use ($attachment): void {
                        $disk = (string) ($attachment->storage_disk ?: config('messenger.disk', 'messenger'));
                        $path = (string) $attachment->storage_path;
                        $deleted = false;

                        if ($path !== '' && Storage::disk($disk)->exists($path)) {
                            $deleted = Storage::disk($disk)->delete($path);
                        }

                        MessengerAttachment::query()
                            ->whereKey($attachment->id)
                            ->update([
                                'status' => $deleted ? MessengerAttachment::STATUS_DELETED : MessengerAttachment::STATUS_MISSING,
                                'modifiedDateTime' => now(),
                            ]);

                        $this->writeAudit('messenger.attachment.pruned', 'messenger_attachments', (string) $attachment->id, [
                            'conversation_id' => (int) $attachment->conversation_id,
                            'file_deleted' => $deleted,
                        ]);
                    });
                }
            });

        return $count;
    }

    /**
     * @param  array<int, int>  $conversationIds
     */
    private function pruneRevisions(MessengerRetentionPolicy $policy, array $conversationIds, int $chunkSize, bool $dryRun): int
    {
        $days = (int) $policy->revision_retention_days;
        if ($days <= 0) {
            return 0;
        }

        $cutoff = now()->subDays($days);
        $count = 0;

        MessengerMessageRevision::query()
            ->select(['messenger_message_revisions.id', 'messenger_message_revisions.message_id'])
            ->join('messenger_messages', 'messenger_messages.id', '=', 'messenger_message_revisions.message_id')
            ->whereIn('messenger_messages.conversation_id', $conversationIds)
            ->where('messenger_message_revisions.createdDateTime', '<=', $cutoff)
            ->orderBy('messenger_message_revisions.id')
            ->chunkById($chunkSize, function ($revisions) use (&$count, $dryRun): void {
                foreach ($revisions as $revision) {
                    $count++;
                    if ($dryRun) {
                        continue;
                    }

                    DB::transaction(function () use ($revision): void {
                        MessengerMessageRevision::query()->whereKey($revision->id)->delete();
                        $this->writeAudit('messenger.revision.pruned', 'messenger_message_revisions', (string) $revision->id, [
                            'message_id' => (int) $revision->message_id,
                        ]);
                    });
                }
            }, 'messenger_message_revisions.id');

        return $count;
    }

    /**
     * @param  array<string, int|bool|string|null>  $context
     */
    private function writeAudit(string $action, string $subjectType, string $subjectId, array $context): void
    {
        MessengerAuditLog::query()->create([
            'actor_user_id' => null,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'result' => 'success',
            'error_code' => null,
            'context' => $context,
            'createdDateTime' => now(),
        ]);
    }
}

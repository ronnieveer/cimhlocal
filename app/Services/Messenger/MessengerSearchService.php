<?php

namespace App\Services\Messenger;

use App\Models\MessengerAttachment;
use App\Models\MessengerConversation;
use App\Models\MessengerMessage;
use App\Models\MessengerParticipant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class MessengerSearchService
{
    public function __construct(private readonly MessengerAccessService $access) {}

    public function messages(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);
        $q = trim((string) ($filters['q'] ?? ''));

        $query = MessengerMessage::query()
            ->select([
                'messenger_messages.id',
                'messenger_messages.conversation_id',
                'messenger_messages.sender_user_id',
                'messenger_messages.body',
                'messenger_messages.status',
                'messenger_messages.createdDateTime',
            ])
            ->join('messenger_participants as mp', function ($join) use ($user): void {
                $join->on('mp.conversation_id', '=', 'messenger_messages.conversation_id')
                    ->where('mp.app_user_id', '=', $user->id)
                    ->where('mp.status', '=', MessengerParticipant::STATUS_ACTIVE);
            })
            ->join('messenger_conversations as mc', 'mc.id', '=', 'messenger_messages.conversation_id')
            ->where('mc.status', '!=', MessengerConversation::STATUS_DELETED)
            ->where('messenger_messages.status', '!=', MessengerMessage::STATUS_DELETED);

        if (! empty($filters['conversation_id'])) {
            $conversationId = (int) $filters['conversation_id'];
            $query->where('messenger_messages.conversation_id', $conversationId);
            $conversation = MessengerConversation::query()->find($conversationId);
            if ($conversation) {
                $this->access->assertConversationAccessible($user, $conversation);
            }
        }

        if (! empty($filters['sender_id'])) {
            $query->where('messenger_messages.sender_user_id', (int) $filters['sender_id']);
        }
        if (! empty($filters['from'])) {
            $query->where('messenger_messages.createdDateTime', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->where('messenger_messages.createdDateTime', '<=', $filters['to']);
        }

        if ($q !== '') {
            if (mb_strlen($q) >= 3) {
                $boolean = $this->toBooleanModeQuery($q);
                $query->whereRaw('MATCH(messenger_messages.search_vector) AGAINST(? IN BOOLEAN MODE)', [$boolean]);
            } else {
                $query->where('messenger_messages.body', 'like', '%'.$q.'%');
            }
        }

        $query->orderByDesc('messenger_messages.id');

        $paginator = $query->paginate($perPage);
        $paginator->getCollection()->transform(function ($row) use ($q): array {
            $body = (string) ($row->body ?? '');
            $excerpt = $q !== '' ? $this->excerpt($body, $q) : mb_substr($body, 0, 160);

            return [
                'id' => (int) $row->id,
                'conversation_id' => (int) $row->conversation_id,
                'sender_user_id' => (int) $row->sender_user_id,
                'body' => $excerpt,
                'createdDateTime' => $row->createdDateTime,
            ];
        });

        return $paginator;
    }

    public function attachments(User $user, array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 100);
        $q = trim((string) ($filters['q'] ?? ''));

        $query = MessengerAttachment::query()
            ->select([
                'messenger_attachments.id',
                'messenger_attachments.conversation_id',
                'messenger_attachments.message_id',
                'messenger_attachments.uploader_user_id',
                'messenger_attachments.original_filename',
                'messenger_attachments.mime_type',
                'messenger_attachments.extension',
                'messenger_attachments.size_bytes',
                'messenger_attachments.kind',
                'messenger_attachments.status',
                'messenger_attachments.createdDateTime',
            ])
            ->join('messenger_participants as mp', function ($join) use ($user): void {
                $join->on('mp.conversation_id', '=', 'messenger_attachments.conversation_id')
                    ->where('mp.app_user_id', '=', $user->id)
                    ->where('mp.status', '=', MessengerParticipant::STATUS_ACTIVE);
            })
            ->join('messenger_conversations as mc', 'mc.id', '=', 'messenger_attachments.conversation_id')
            ->where('mc.status', '!=', MessengerConversation::STATUS_DELETED)
            ->whereNotIn('messenger_attachments.status', [MessengerAttachment::STATUS_DELETED, MessengerAttachment::STATUS_MISSING]);

        if (! empty($filters['conversation_id'])) {
            $conversationId = (int) $filters['conversation_id'];
            $query->where('messenger_attachments.conversation_id', $conversationId);
            $conversation = MessengerConversation::query()->find($conversationId);
            if ($conversation) {
                $this->access->assertConversationAccessible($user, $conversation);
            }
        }

        if (! empty($filters['kind'])) {
            $query->where('messenger_attachments.kind', $filters['kind']);
        }

        if ($q !== '') {
            $query->where(function (Builder $builder) use ($q): void {
                $builder->where('messenger_attachments.original_filename', 'like', '%'.$q.'%')
                    ->orWhere('messenger_attachments.mime_type', 'like', '%'.$q.'%')
                    ->orWhere('messenger_attachments.extension', 'like', '%'.$q.'%');
            });
        }

        $query->orderByDesc('messenger_attachments.id');
        $paginator = $query->paginate($perPage);

        $paginator->getCollection()->transform(fn ($row) => [
            'id' => (int) $row->id,
            'conversation_id' => (int) $row->conversation_id,
            'message_id' => $row->message_id ? (int) $row->message_id : null,
            'uploader_user_id' => (int) $row->uploader_user_id,
            'original_filename' => $row->original_filename,
            'mime_type' => $row->mime_type,
            'extension' => $row->extension,
            'size_bytes' => (int) $row->size_bytes,
            'kind' => $row->kind,
            'status' => (int) $row->status,
            'createdDateTime' => $row->createdDateTime,
            'download_url' => '/api/messenger/attachments/'.$row->id.'/download',
        ]);

        return $paginator;
    }

    private function toBooleanModeQuery(string $q): string
    {
        $terms = preg_split('/\s+/', trim($q)) ?: [];
        $parts = [];
        foreach ($terms as $term) {
            $clean = preg_replace('/[+\-><()~*\"@]+/', ' ', $term);
            $clean = trim((string) $clean);
            if ($clean === '') {
                continue;
            }
            $parts[] = '+'.$clean.'*';
        }

        return $parts !== [] ? implode(' ', $parts) : $q;
    }

    private function excerpt(string $body, string $q): string
    {
        $pos = mb_stripos($body, $q);
        if ($pos === false) {
            return mb_substr($body, 0, 160);
        }
        $start = max($pos - 60, 0);

        return mb_substr($body, $start, 160);
    }
}

<?php

namespace App\Services\Messenger;

use App\Models\MessengerAttachment;
use App\Models\MessengerConversation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessengerAttachmentService
{
    public function __construct(
        private readonly MessengerAccessService $access,
        private readonly MessengerAuditService $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function upload(User $user, MessengerConversation $conversation, UploadedFile $file): array
    {
        $this->access->assertConversationAccessible($user, $conversation);

        $disk = (string) config('messenger.disk', 'messenger');
        $detectedMime = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin'));
        $kind = $this->kindForMime($detectedMime);
        $random = Str::random(40);
        $path = 'messenger/'.now()->format('Y/m').'/'.$random.'.'.$extension;

        Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path));

        $attachment = MessengerAttachment::create([
            'conversation_id' => $conversation->id,
            'message_id' => null,
            'uploader_user_id' => $user->id,
            'storage_disk' => $disk,
            'storage_path' => $path,
            'original_filename' => mb_substr((string) $file->getClientOriginalName(), 0, 255),
            'mime_type' => $detectedMime,
            'extension' => $extension,
            'size_bytes' => (int) $file->getSize(),
            'kind' => $kind,
            'checksum' => hash_file('sha256', $file->getRealPath() ?: '') ?: null,
            'status' => MessengerAttachment::STATUS_PENDING,
            'version' => 1,
        ]);

        $this->audit->log($user, 'messenger.attachment.uploaded', 'success', 'attachment', $attachment->id, null, [
            'conversation_id' => $conversation->id,
            'mime_type' => $detectedMime,
            'size_bytes' => $attachment->size_bytes,
        ]);

        return $this->serialize($attachment);
    }

    public function download(User $user, MessengerAttachment $attachment): StreamedResponse
    {
        $conversation = MessengerConversation::query()->findOrFail($attachment->conversation_id);
        $this->access->assertConversationAccessible($user, $conversation);

        if (in_array((int) $attachment->status, [MessengerAttachment::STATUS_DELETED, MessengerAttachment::STATUS_MISSING], true)) {
            throw ValidationException::withMessages(['attachment' => 'Attachment is unavailable.']);
        }

        $disk = $attachment->storage_disk ?: (string) config('messenger.disk', 'messenger');
        if (! Storage::disk($disk)->exists($attachment->storage_path)) {
            $attachment->update(['status' => MessengerAttachment::STATUS_MISSING]);
            throw ValidationException::withMessages(['attachment' => 'Attachment file is missing.']);
        }

        $this->audit->log($user, 'messenger.attachment.downloaded', 'success', 'attachment', $attachment->id, null, [
            'conversation_id' => $conversation->id,
        ]);

        $filename = $attachment->original_filename ?: ('attachment-'.$attachment->id.'.'.$attachment->extension);

        return Storage::disk($disk)->download($attachment->storage_path, $filename, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(User $user, MessengerAttachment $attachment): void
    {
        $conversation = MessengerConversation::query()->findOrFail($attachment->conversation_id);
        $participant = $this->access->assertConversationAccessible($user, $conversation);

        $isUploader = (int) $attachment->uploader_user_id === (int) $user->id;
        $isOwnerAdmin = in_array($participant->role, ['owner', 'admin'], true);
        if (! $isUploader && ! $isOwnerAdmin) {
            throw new AuthorizationException('You do not have permission to delete this attachment.');
        }

        $disk = $attachment->storage_disk ?: (string) config('messenger.disk', 'messenger');
        if (Storage::disk($disk)->exists($attachment->storage_path)) {
            Storage::disk($disk)->delete($attachment->storage_path);
        }

        $attachment->update([
            'status' => MessengerAttachment::STATUS_DELETED,
            'message_id' => null,
        ]);

        $this->audit->log($user, 'messenger.attachment.deleted', 'success', 'attachment', $attachment->id, null, [
            'conversation_id' => $conversation->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function serialize(MessengerAttachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'conversation_id' => $attachment->conversation_id,
            'message_id' => $attachment->message_id,
            'uploader_user_id' => $attachment->uploader_user_id,
            'original_filename' => $attachment->original_filename,
            'mime_type' => $attachment->mime_type,
            'extension' => $attachment->extension,
            'size_bytes' => (int) $attachment->size_bytes,
            'kind' => $attachment->kind,
            'status' => (int) $attachment->status,
            'download_url' => '/api/messenger/attachments/'.$attachment->id.'/download',
            'createdDateTime' => $attachment->createdDateTime,
        ];
    }

    private function kindForMime(string $mime): string
    {
        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }
        if (str_starts_with($mime, 'audio/')) {
            return 'audio';
        }
        if (str_starts_with($mime, 'video/')) {
            return 'video';
        }
        if (in_array($mime, ['application/pdf', 'text/plain', 'text/csv', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], true)) {
            return 'document';
        }

        return 'other';
    }
}

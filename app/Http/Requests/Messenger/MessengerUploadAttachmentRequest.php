<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class MessengerUploadAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('messenger.max_attachment_kb', 10240);
        $mimes = (array) config('messenger.allowed_attachment_mimes', []);

        return [
            'conversation_id' => ['required', 'integer', 'exists:messenger_conversations,id'],
            'file' => [
                'required',
                File::types($this->extensionsFromMimes($mimes))->max($maxKb),
                'mimetypes:'.implode(',', $mimes),
            ],
        ];
    }

    /**
     * @param  array<int, string>  $mimes
     * @return array<int, string>
     */
    private function extensionsFromMimes(array $mimes): array
    {
        $map = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
            'text/csv' => 'csv',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'audio/mpeg' => 'mp3',
            'audio/wav' => 'wav',
            'video/mp4' => 'mp4',
        ];

        $extensions = [];
        foreach ($mimes as $mime) {
            if (isset($map[$mime])) {
                $extensions[] = $map[$mime];
            }
        }

        return array_values(array_unique($extensions));
    }
}

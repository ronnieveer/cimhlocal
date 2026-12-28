<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;

class MessengerSendMessageRequest extends FormRequest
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
        $max = (int) config('messenger.max_message_length', 10000);

        return [
            'body' => ['nullable', 'string', 'max:'.$max],
            'reply_to_message_id' => ['nullable', 'integer', 'exists:messenger_messages,id'],
            'forwarded_from_message_id' => ['nullable', 'integer', 'exists:messenger_messages,id'],
            'attachment_ids' => ['nullable', 'array'],
            'attachment_ids.*' => ['integer', 'distinct', 'exists:messenger_attachments,id'],
            'mentions' => ['sometimes', 'nullable', 'array', 'max:50'],
            'mentions.*' => ['array'],
            'mentions.*.user_id' => ['sometimes', 'nullable', 'integer'],
            'mentions.*.user_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mentions.*.name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mentions.*.all' => ['sometimes', 'boolean'],
            'client_request_id' => ['nullable', 'string', 'max:36'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('body') && $this->input('body') !== null) {
            $this->merge(['body' => trim((string) $this->input('body'))]);
        }
    }
}

<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;

class MessengerEditMessageRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:'.$max],
            'version' => ['required', 'integer', 'min:1'],
            'mentions' => ['sometimes', 'nullable', 'array', 'max:50'],
            'mentions.*' => ['array'],
            'mentions.*.user_id' => ['sometimes', 'nullable', 'integer'],
            'mentions.*.user_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mentions.*.name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mentions.*.all' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('body') && $this->input('body') !== null) {
            $this->merge(['body' => trim((string) $this->input('body'))]);
        }
    }
}

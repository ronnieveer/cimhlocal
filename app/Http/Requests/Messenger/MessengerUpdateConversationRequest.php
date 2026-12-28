<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;

class MessengerUpdateConversationRequest extends FormRequest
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
        return [
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'group_wallpaper' => ['sometimes', 'nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_\-:#.,() ]+$/'],
            'message_retention_days' => ['sometimes', 'nullable', 'integer', 'in:1,7,15,30,90,180,365,730'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('title') && $this->input('title') !== null) {
            $this->merge(['title' => trim((string) $this->input('title'))]);
        }
    }
}

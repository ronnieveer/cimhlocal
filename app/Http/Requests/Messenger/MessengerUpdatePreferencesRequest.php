<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;

class MessengerUpdatePreferencesRequest extends FormRequest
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
            'conversation_id' => ['nullable', 'integer', 'exists:messenger_conversations,id'],
            'preferences' => ['required', 'array'],
            'preferences.muted' => ['sometimes', 'boolean'],
            'preferences.desktop_alerts' => ['sometimes', 'boolean'],
            'preferences.compact_view' => ['sometimes', 'boolean'],
            'preferences.pinned' => ['sometimes', 'boolean'],
            'preferences.wallpaper' => ['sometimes', 'nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9_\-:#.,() ]+$/'],
            'preferences.bubble_color' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'preferences.presence_status' => ['sometimes', 'string', 'in:online,busy,dnd'],
        ];
    }
}

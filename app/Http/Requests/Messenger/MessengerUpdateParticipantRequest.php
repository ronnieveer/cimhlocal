<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;

class MessengerUpdateParticipantRequest extends FormRequest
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
            'role' => ['sometimes', 'nullable', 'string', 'in:owner,admin,moderator,member'],
            'status' => ['sometimes', 'nullable', 'integer', 'in:0,1,2,3'],
        ];
    }
}

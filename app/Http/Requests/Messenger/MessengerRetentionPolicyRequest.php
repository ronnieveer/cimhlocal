<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;

class MessengerRetentionPolicyRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:128'],
            'applies_to_type' => ['required', 'string', 'in:dm,group,saved,ticket,all'],
            'message_retention_days' => ['nullable', 'integer', 'min:0'],
            'attachment_retention_days' => ['nullable', 'integer', 'min:0'],
            'revision_retention_days' => ['nullable', 'integer', 'min:0'],
            'delete_on_conversation_delete' => ['nullable', 'boolean'],
            'legal_hold' => ['nullable', 'boolean'],
            'backup_delete_after_days' => ['nullable', 'integer', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }
    }
}

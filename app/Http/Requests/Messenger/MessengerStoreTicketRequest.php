<?php

namespace App\Http\Requests\Messenger;

use Illuminate\Foundation\Http\FormRequest;

class MessengerStoreTicketRequest extends FormRequest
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
            'ticket_reference' => ['required', 'string', 'max:64'],
            'subject' => ['nullable', 'string', 'max:255'],
            'participant_ids' => ['nullable', 'array'],
            'participant_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('ticket_reference')) {
            $this->merge(['ticket_reference' => trim((string) $this->input('ticket_reference'))]);
        }
        if ($this->has('subject') && $this->input('subject') !== null) {
            $this->merge(['subject' => trim((string) $this->input('subject'))]);
        }
    }
}

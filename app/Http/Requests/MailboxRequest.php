<?php

namespace App\Http\Requests;

use App\Rules\ReadableMailbox;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MailboxRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => [
                'bail', 'required', 'email', 'max:255',
                Rule::unique('mailboxes')->where('store_id', $this->user()->id)->ignore($this->route('mailbox')),
                new ReadableMailbox,
            ],
            'password' => [Rule::requiredIf(fn () => ReadableMailbox::needsPassword($this->input('email'))), 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => __('You have already saved this mailbox.')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }
}

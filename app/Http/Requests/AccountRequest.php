<?php

namespace App\Http\Requests;

use App\Models\Platform;
use App\Utils\MailServer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function rules(MailServer $mailServer): array
    {
        return [
            'title' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'steam_password' => 'nullable|string|max:255',
            'otp_type' => 'required|in:email,totp,none',
            'email' => ['bail', 'nullable', 'email', 'max:255', function (string $attribute, string $value, Closure $fail) use ($mailServer) {
                if ($this->input('otp_type') === 'email' && $mailServer->for($value) === null) {
                    $fail(__('Codes cannot be read from Outlook, Hotmail and Proton mailboxes, because they do not accept a password. Use another email or choose another login code.'));
                }
            }],
            'password' => 'nullable|string|max:255',
            'has_rockstar' => 'boolean',
            'rockstar_secret' => 'nullable|required_if:otp_type,totp|string|max:1000',
            // Kapatılmış bir platformdaki hesap da düzenlenebilmeli
            'platform_name' => ['nullable', Rule::in([...Platform::where('active', true)->pluck('name'), $this->route('account')?->platform_name])],
            'steam_app_id' => 'nullable|string|max:20',
            'custom_cover_url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/[^/])#i'],
            'notes' => 'nullable|string|max:5000',
            'show_for_all' => 'boolean',
            'min_tier' => 'nullable|in:bronze,silver,gold',
        ];
    }

    /** İşaretlenmemiş kutu formda hiç gelmez; kapalı sayılır. Gizli anahtar varsa 2FA da açıktır. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'has_rockstar' => $this->filled('rockstar_secret') && $this->input('otp_type') !== 'none',
            'show_for_all' => $this->boolean('show_for_all'),
        ]);
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Platform;
use App\Rules\ReadableMailbox;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function rules(): array
    {
        $codeByEmail = $this->input('otp_type') === 'email';
        $newMailbox = $this->input('mailbox_id') === 'new';

        return [
            'title' => 'required|string|max:255',
            'username' => 'required|string|max:255',
            'steam_password' => 'nullable|string|max:255',
            'otp_type' => 'required|in:email,totp,none',
            // Kayıtlı bir kutu ya da "new": o zaman kutu email ve password alanlarıyla kaydedilir
            'mailbox_id' => [Rule::requiredIf($codeByEmail), 'nullable', function (string $attribute, mixed $value, Closure $fail) use ($codeByEmail) {
                if ($value === 'new') {
                    return;
                }

                $email = ctype_digit((string) $value) ? $this->user()->mailboxes()->whereKey($value)->value('email') : null;

                if ($email === null) {
                    $fail(__('Choose a mailbox from the list.'));
                } elseif ($codeByEmail) {
                    (new ReadableMailbox)->validate($attribute, $email, $fail);
                }
            }],
            'email' => $newMailbox ? ['bail', 'required', 'email', 'max:255', ...($codeByEmail ? [new ReadableMailbox] : [])] : 'exclude',
            'password' => $newMailbox
                ? [Rule::requiredIf(fn () => $codeByEmail && ReadableMailbox::needsPassword($this->input('email'))), 'nullable', 'string', 'max:255']
                : 'exclude',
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

    public function messages(): array
    {
        return ['mailbox_id.required' => __('Choose the mailbox the code arrives in, or another login code.')];
    }

    /** Hesabın alanları. Yeni posta kutusu kaydedilir; aynı adres zaten kayıtlıysa o kutu kullanılır. */
    public function accountData(): array
    {
        $data = $this->safe()->except(['email', 'password']);

        if (($data['mailbox_id'] ?? null) === 'new') {
            $mailbox = $this->user()->mailboxes()->firstOrNew(['email' => strtolower(trim($this->validated('email')))]);
            $mailbox->password = $this->validated('password') ?? $mailbox->password;
            $mailbox->save();
            $data['mailbox_id'] = $mailbox->id;
        }

        return $data;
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

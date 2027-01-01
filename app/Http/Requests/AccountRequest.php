<?php

namespace App\Http\Requests;

use App\Enums\LoginService;
use App\Models\Platform;
use App\Rules\ReadableMailbox;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Hesap formu. Ana giriş ve ikinci giriş aynı alanlardan oluşur; ikincininkiler linked_ ile başlar. */
class AccountRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'steam_app_id' => 'nullable|string|max:20',
            'custom_cover_url' => ['nullable', 'string', 'max:500', 'regex:#^(https?://|/[^/])#i'],
            'notes' => 'nullable|string|max:5000',
            'show_for_all' => 'boolean',
            'min_tier' => 'nullable|in:bronze,silver,gold',
            ...$this->loginRules(),
            'has_linked' => 'boolean',
            ...($this->boolean('has_linked') ? $this->loginRules('linked_') : []),
        ];
    }

    public function messages(): array
    {
        return collect(['', 'linked_'])->mapWithKeys(fn (string $prefix) => [
            $prefix.'mailbox_id.required' => __('Choose the mailbox the code arrives in, or turn the email code off.'),
            $prefix.'username.email' => __('Write the email address of this account. Its codes are found by the address they are sent to.'),
            $prefix.'username.required' => $prefix ? __('Write the email address or username of the second account.') : null,
            $prefix.'platform_name.different' => __('The second account cannot be on the same platform.'),
        ])->filter()->all();
    }

    /** Hesabın kendi alanları ve ana girişi. */
    public function accountData(): array
    {
        $login = $this->loginData();

        return [
            ...$this->safe(['title', 'steam_app_id', 'custom_cover_url', 'notes', 'show_for_all', 'min_tier']),
            ...collect($login)->except('password'),
            'steam_password' => $login['password'],
        ];
    }

    /** İkinci girişin alanları; kapalıysa null. */
    public function linkedData(): ?array
    {
        return $this->boolean('has_linked') ? $this->loginData('linked_') : null;
    }

    /** İşaretlenmemiş kutu formda hiç gelmez; kapalı sayılır. */
    protected function prepareForValidation(): void
    {
        $this->merge(collect(['show_for_all', 'has_linked', 'email_code', 'totp_code', 'linked_email_code', 'linked_totp_code'])
            ->mapWithKeys(fn (string $name) => [$name => $this->boolean($name)])->all());
    }

    private function loginRules(string $prefix = ''): array
    {
        $isLinked = $prefix !== '';
        $account = $this->route('account');
        $service = LoginService::forPlatform($this->string($prefix.'platform_name')->value());
        $codeByEmail = $this->boolean($prefix.'email_code');
        $codeByTotp = $this->boolean($prefix.'totp_code');
        $newMailbox = $this->input($prefix.'mailbox_id') === 'new';

        return [
            // Kapatılmış bir platformdaki hesap da düzenlenebilmeli
            $prefix.'platform_name' => [
                $isLinked ? 'required' : 'nullable',
                Rule::in([...Platform::where('active', true)->pluck('name'), $isLinked ? $account?->linkedLogin?->platform_name : $account?->platform_name]),
                ...($isLinked ? ['different:platform_name'] : []),
            ],
            // Steam dışındaki kod postaları yalnızca alıcı adresinden tanınır. Yalnızca 2FA kodu verilen ikinci girişte ad boş kalabilir.
            $prefix.'username' => [
                Rule::requiredIf(! $isLinked || $codeByEmail || ! $codeByTotp), 'nullable', 'string', 'max:255',
                ...($codeByEmail && $service !== LoginService::Steam ? ['email'] : []),
            ],
            $prefix.'steam_password' => 'nullable|string|max:255',
            $prefix.'email_code' => ['boolean', function (string $attribute, mixed $value, Closure $fail) use ($codeByEmail, $service) {
                if ($codeByEmail && ! $service) {
                    $fail(__('Codes of this platform cannot be read from email. Use the 2FA app instead.'));
                }
            }],
            // Kayıtlı bir kutu ya da "new": o zaman kutu email ve password alanlarıyla kaydedilir
            $prefix.'mailbox_id' => [Rule::requiredIf($codeByEmail), 'nullable', function (string $attribute, mixed $value, Closure $fail) use ($codeByEmail) {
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
            $prefix.'email' => $newMailbox ? ['bail', 'required', 'email', 'max:255', ...($codeByEmail ? [new ReadableMailbox] : [])] : 'exclude',
            $prefix.'password' => $newMailbox
                ? [Rule::requiredIf(fn () => $codeByEmail && ReadableMailbox::needsPassword($this->input($prefix.'email'))), 'nullable', 'string', 'max:255']
                : 'exclude',
            $prefix.'totp_code' => 'boolean',
            $prefix.'totp_secret' => [Rule::requiredIf($codeByTotp), 'nullable', 'string', 'max:1000'],
        ];
    }

    /** Bir girişin doğrulanmış alanları, önek olmadan. Yeni posta kutusu kaydedilir. */
    private function loginData(string $prefix = ''): array
    {
        $value = fn (string $name) => $this->validated($prefix.$name);

        return [
            'platform_name' => $value('platform_name'),
            'username' => $value('username'),
            'password' => $value('steam_password'),
            'email_code' => $value('email_code'),
            'mailbox_id' => $value('mailbox_id') === 'new' ? $this->saveMailbox($value('email'), $value('password')) : $value('mailbox_id'),
            'totp_code' => $value('totp_code'),
            'totp_secret' => $value('totp_secret'),
        ];
    }

    /** Aynı adres zaten kayıtlıysa o kutu kullanılır. */
    private function saveMailbox(string $email, ?string $password): int
    {
        $mailbox = $this->user()->mailboxes()->firstOrNew(['email' => strtolower(trim($email))]);
        $mailbox->password = $password ?? $mailbox->password;
        $mailbox->save();

        return $mailbox->id;
    }
}

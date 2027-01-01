<?php

namespace App\Models\Concerns;

use App\Enums\LoginService;
use App\Models\Mailbox;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir platforma giriş bilgisi: hesabın ana girişi (Account) ya da oyunun istediği ikinci hesap (LinkedLogin). */
trait SignsIn
{
    /** Giriş kodunun geldiği posta kutusu. */
    public function mailbox(): BelongsTo
    {
        return $this->belongsTo(Mailbox::class);
    }

    public function service(): ?LoginService
    {
        return LoginService::forPlatform($this->platform_name);
    }

    /** Müşteriye gösterilen kısa ad: "EA App" yerine "EA" */
    public function serviceName(): string
    {
        return $this->service()?->label() ?? $this->platform_name;
    }

    /** @return list<'email'|'totp'> */
    public function codeTypes(): array
    {
        return array_keys(array_filter(['email' => $this->email_code, 'totp' => $this->totp_code]));
    }
}

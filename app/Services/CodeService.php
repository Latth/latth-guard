<?php

namespace App\Services;

use App\Exceptions\KeyException;
use App\Models\Account;
use App\Models\KeySlot;
use App\Models\LinkedLogin;
use App\Utils\TotpService;
use Illuminate\Support\Facades\Cache;

/** Anahtar sahibine giriş kodu verir: anahtar geçerliliği, bekleme süresi ve kod sınırı burada uygulanır. */
class CodeService
{
    public function __construct(
        private KeyService $keys,
        private LoginMailService $mails,
        private TotpService $totp,
    ) {}

    /**
     * @param  string  $login  main ya da linked, Account::logins()
     * @param  string  $type  email ya da totp
     */
    public function code(KeySlot $slot, string $login, string $type, ?string $ip = null): string
    {
        set_time_limit(120);
        $this->keys->ensureUsable($slot->licenseKey);

        // Aynı oyun için aynı anda tek istek çalışır; bekleme süresi ve kod sınırı art arda isteklerle aşılamaz
        $lock = Cache::lock('slot-code:'.$slot->id, 120);

        if (! $lock->get()) {
            throw KeyException::wait(10);
        }

        try {
            $slot = $slot->fresh(['licenseKey', 'account.linkedLogin', 'codes']);
            $account = $slot->account ?? throw new KeyException('Account not found.', 404);
            $signIn = $account->logins()->get($login) ?? throw new KeyException('This account has no second login.', 404);

            if ($slot->codesLeft($login) === 0) {
                throw new KeyException('All codes of this login have been used. Contact your seller.', 403);
            }

            if (($seconds = $slot->secondsUntilCode($login, $type)) > 0) {
                throw KeyException::wait($seconds);
            }

            $code = $type === 'totp' ? $this->totpCode($signIn) : $this->emailCode($signIn);
            $this->record($slot, $login, $type, $code);
            $this->keys->startUsage($slot->licenseKey, $ip);

            return $code;
        } finally {
            $lock->release();
        }
    }

    private function emailCode(Account|LinkedLogin $signIn): string
    {
        if (! $signIn->email_code) {
            throw new KeyException('This login does not get codes by email.', 400);
        }

        return $this->mails->latestCode($signIn);
    }

    private function totpCode(Account|LinkedLogin $signIn): string
    {
        if (! $signIn->totp_code || ! $signIn->totp_secret) {
            throw new KeyException('This account does not have 2FA configured.', 400);
        }

        return $this->totp->currentCode($signIn->totp_secret) ?? throw new KeyException('Failed to generate 2FA code.', 500);
    }

    /** 2FA kodu saklanmaz. Postadaki aynı kodu yeniden istemek kod sayısını artırmaz. */
    private function record(KeySlot $slot, string $login, string $type, string $code): void
    {
        $last = $slot->codeOf($login, $type);
        $isRepeat = $type === 'email' && $last?->code === $code;

        $slot->codes()->updateOrCreate(['login' => $login, 'type' => $type], [
            'code' => $type === 'email' ? $code : null,
            'taken_at' => now(),
            'total' => ($last->total ?? 0) + ($isRepeat ? 0 : 1),
        ]);
    }
}

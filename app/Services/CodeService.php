<?php

namespace App\Services;

use App\Exceptions\KeyException;
use App\Models\Account;
use App\Models\KeySlot;
use App\Utils\TotpService;
use Closure;
use Illuminate\Support\Facades\Cache;

/** Anahtar sahibine giriş kodu verir: anahtar geçerliliği ve bekleme süresi burada uygulanır. */
class CodeService
{
    public function __construct(
        private KeyService $keys,
        private SteamGuardService $steamGuard,
        private TotpService $totp,
    ) {}

    public function steamGuardCode(KeySlot $slot, ?string $ip = null): string
    {
        set_time_limit(120);

        return $this->once($slot, function (KeySlot $slot, Account $account) use ($ip) {
            $this->ensureReady($slot->secondsUntilGuardCode());

            $code = $this->steamGuard->latestCode($account);

            $slot->update(['last_code' => $code, 'last_code_get' => now()]);
            $this->keys->startUsage($slot->licenseKey, $ip);

            return $code;
        });
    }

    public function rockstarCode(KeySlot $slot, ?string $ip = null): string
    {
        return $this->once($slot, function (KeySlot $slot, Account $account) use ($ip) {
            $this->ensureReady($slot->secondsUntilRockstarCode());

            if (! $account->has_rockstar || ! $account->rockstar_secret) {
                throw new KeyException('This account does not have 2FA configured.', 400);
            }

            $code = $this->totp->currentCode($account->rockstar_secret)
                ?? throw new KeyException('Failed to generate 2FA code.', 500);

            $slot->update(['rockstar_last_used' => now()]);
            $this->keys->startUsage($slot->licenseKey, $ip);

            return $code;
        });
    }

    /** Aynı oyun için aynı anda tek istek çalışır; bekleme süresi art arda isteklerle aşılamaz. */
    private function once(KeySlot $slot, Closure $callback): string
    {
        $this->keys->ensureUsable($slot->licenseKey);

        $lock = Cache::lock('slot-code:'.$slot->id, 120);

        if (! $lock->get()) {
            throw KeyException::wait(10);
        }

        try {
            $slot = $slot->fresh(['licenseKey', 'account']);

            return $callback($slot, $slot->account ?? throw new KeyException('Account not found.', 404));
        } finally {
            $lock->release();
        }
    }

    private function ensureReady(int $seconds): void
    {
        if ($seconds > 0) {
            throw KeyException::wait($seconds);
        }
    }
}

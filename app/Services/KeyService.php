<?php

namespace App\Services;

use App\Exceptions\KeyException;
use App\Models\Account;
use App\Models\Customer;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Anahtar üretme ve oyun bağlama kuralları. Panel, müşteri sayfaları ve API
 * aynı kurallara uysun diye bu işlemler yalnızca buradan yapılır.
 */
class KeyService
{
    /**
     * Mağaza için anahtar üretir; hesap verilirse hepsine bağlar.
     *
     * @param  array{max_accounts?: ?int, end_date?: ?int, refresh_get_time?: ?int}  $options
     * @return Collection<int, LicenseKey>
     */
    public function generate(Store $store, int $quantity = 1, ?int $accountId = null, ?string $prefix = null, array $options = []): Collection
    {
        return DB::transaction(function () use ($store, $quantity, $accountId, $prefix, $options) {
            $limits = Store::whereKey($store->id)->lockForUpdate()->firstOrFail(['id', 'max_generate', 'generated_count']);

            if ($limits->max_generate !== null && $limits->generated_count + $quantity > $limits->max_generate) {
                throw new KeyException('Your key limit allows :remaining more keys.', 403, [
                    'remaining' => max(0, $limits->max_generate - $limits->generated_count),
                ]);
            }

            $account = $accountId ? $this->sellableAccount($store, $accountId, $quantity) : null;
            $limits->increment('generated_count', $quantity);

            $keys = new Collection;

            for ($i = 0; $i < $quantity; $i++) {
                $key = $store->licenseKeys()->create([
                    'use_key' => $this->newKey($prefix),
                    'max_accounts' => $options['max_accounts'] ?? 1,
                    'end_date' => $options['end_date'] ?? null,
                    'refresh_get_time' => $options['refresh_get_time'] ?? null,
                ]);

                if ($account) {
                    $key->slots()->create(['account_id' => $account->id, 'used_game' => $account->title]);
                }

                $keys->push($key);
            }

            return $keys;
        });
    }

    /** Müşteriye tek oyunluk hediye anahtar. Mağazanın üretim limitinden düşmez. */
    public function generateReward(Store $store, Customer $customer, ?string $prefix = null): LicenseKey
    {
        return $store->licenseKeys()->create([
            'customer_id' => $customer->id,
            'use_key' => $this->newKey($prefix ?: 'REWARD'),
            'is_reward' => true,
        ]);
    }

    /** Anahtarın boş bir slotuna oyun bağlar. */
    public function bind(LicenseKey $key, int $accountId): KeySlot
    {
        return DB::transaction(function () use ($key, $accountId) {
            // Kilit: aynı anahtarla eşzamanlı istekler slot limitini aşamaz
            $key = LicenseKey::whereKey($key->id)->lockForUpdate()->firstOrFail();
            $this->ensureUsable($key);

            if ($key->freeSlots() < 1) {
                throw new KeyException('This key already has a game attached.', 409);
            }

            $this->ensureNotBound($key, $accountId);
            $account = $this->sellableAccount($key->store, $accountId);

            return $key->slots()->create(['account_id' => $account->id, 'used_game' => $account->title]);
        });
    }

    /** Bağlı oyunu başka bir hesapla değiştirir; yeni hesap bekleme süresiz başlar. */
    public function replace(KeySlot $slot, int $accountId): KeySlot
    {
        return DB::transaction(function () use ($slot, $accountId) {
            $key = LicenseKey::whereKey($slot->license_key_id)->lockForUpdate()->firstOrFail();

            if ($slot->account_id === $accountId) {
                return $slot;
            }

            $this->ensureNotBound($key, $accountId);
            $account = $this->sellableAccount($key->store, $accountId);

            $slot->update([
                'account_id' => $account->id,
                'used_game' => $account->title,
                'last_code' => null,
                'last_code_get' => null,
                'rockstar_last_used' => null,
            ]);

            return $slot;
        });
    }

    /** Anahtardaki tüm oyunların kod bekleme süresini sıfırlar. */
    public function resetTimers(LicenseKey $key): void
    {
        $key->slots()->update(['last_code' => null, 'last_code_get' => null, 'rockstar_last_used' => null]);
    }

    /** Süre, müşteri hesap bilgisini ilk gördüğünde başlar. */
    public function startUsage(LicenseKey $key, ?string $ip = null): void
    {
        $key->first_use ??= now();
        $key->last_ip = $ip ?? $key->last_ip;
        $key->save();
    }

    public function ensureUsable(LicenseKey $key): void
    {
        if (! $key->isUsable()) {
            throw KeyException::unusable($key->isDisabled());
        }
    }

    private function ensureNotBound(LicenseKey $key, int $accountId): void
    {
        if ($key->slots()->where('account_id', $accountId)->exists()) {
            throw new KeyException('This game is already added to your key.', 409);
        }
    }

    /** Hesabı, mağaza bu kadar anahtara bağlayabiliyorsa döndürür. */
    private function sellableAccount(Store $store, int $accountId, int $quantity = 1): Account
    {
        $unavailable = new KeyException('This game is not available for your key.', 404);

        if (! $store->isDealer()) {
            return $store->accounts()->find($accountId) ?? throw $unavailable;
        }

        $access = $store->accountAccess()
            ->where('account_id', $accountId)
            ->where('enabled', true)
            ->whereHas('account', fn ($query) => $query->where('store_id', $store->parent_store_id))
            ->lockForUpdate()
            ->first() ?? throw $unavailable;

        if (! $access->hasRoomFor($quantity, lock: true)) {
            throw new KeyException('The sales limit for this game has been reached.', 403);
        }

        return $access->account;
    }

    private function newKey(?string $prefix): string
    {
        $key = strtoupper(bin2hex(random_bytes(9)));

        return $prefix ? strtoupper($prefix).'-'.$key : $key;
    }
}

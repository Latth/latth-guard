<?php

namespace App\Services;

use App\Exceptions\KeyException;
use App\Models\Customer;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

/** "X oyun al, 1 bedava kazan" kampanyası: kazanılan ve alınan ödüller. */
class RewardService
{
    public function __construct(private KeyService $keys) {}

    /** Müşterinin mağazadaki kampanya durumu; aktif kampanya yoksa null. */
    public function progress(Customer $customer, Store $store): ?array
    {
        $event = $store->activePredefinedEvents()->where('reward_threshold', '>', 0)->first();

        if (! $event) {
            return null;
        }

        $threshold = $event->reward_threshold;

        // Hediye ve kapatılmış anahtarlar sayılmaz
        $count = KeySlot::whereHas('licenseKey', fn ($query) => $query
            ->where('customer_id', $customer->id)
            ->where('store_id', $store->id)
            ->where('is_reward', false)
            ->where('status', '!=', 0))
            ->count();

        $claimed = $customer->rewards()
            ->where('store_id', $store->id)
            ->where('predefined_event_id', $event->id)
            ->count();

        $earned = intdiv($count, $threshold);
        $unclaimed = max(0, $earned - $claimed);
        $progress = $count % $threshold;

        return [
            'event' => $event,
            'threshold' => $threshold,
            'count' => $count,
            'earned' => $earned,
            'claimed' => $claimed,
            'unclaimed' => $unclaimed,
            'eligible' => $unclaimed > 0,
            'next_batch_at' => ($claimed + 1) * $threshold,
            'progress_into' => $progress,
            // Talep edilmemiş ödül varken çubuk dolu görünür
            'progress_pct' => $unclaimed > 0 ? 100 : (int) round($progress / $threshold * 100),
            'remaining' => $unclaimed > 0 ? 0 : $threshold - $progress,
        ];
    }

    public function claim(Customer $customer, Store $store): LicenseKey
    {
        return DB::transaction(function () use ($customer, $store) {
            // Müşteri satırı kilitlenir; eşzamanlı istekler aynı ödülü iki kez alamaz
            $customer = Customer::whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $progress = $this->progress($customer, $store)
                ?? throw new KeyException('This campaign is no longer active.');

            if (! $progress['eligible']) {
                throw new KeyException('You have not reached the required number of games yet.');
            }

            $key = $this->keys->generateReward($store, $customer);

            $customer->rewards()->create([
                'store_id' => $store->id,
                'predefined_event_id' => $progress['event']->id,
                'reward_key_id' => $key->id,
            ]);

            return $key;
        });
    }
}

<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AccountReport;
use App\Models\Customer;
use App\Models\DealerApplication;
use App\Models\LicenseKey;
use App\Models\Notification;
use App\Models\PredefinedEvent;
use App\Models\Store;
use App\Models\StorePredefinedEvent;
use App\Services\KeyService;
use Illuminate\Database\Seeder;

/**
 * Uygulamayı denemek için örnek veriler. Oyunlar ve hesaplar uydurmadır.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    private const GAMES = [
        ['Deep Route', 'deep-route', 'Steam', 'email', true],
        ['Last Bend', 'last-bend', 'Steam', 'email', true],
        ['North Line', 'north-line', 'Steam', 'none', true],
        ['Neon Harbor', 'neon-harbor', 'Steam', 'none', true],
        ['Hourglass', 'hourglass', 'Rockstar', 'totp', true],
        ['Orbit 9', 'orbit-9', 'Steam', 'email', false],
        ['Root', 'root', 'Steam', 'email', false],
    ];

    public function run(KeyService $keys): void
    {
        if (Store::where('slug', 'nova-games')->exists()) {
            $this->command?->warn('Demo data already exists.');

            return;
        }

        $this->call(DatabaseSeeder::class);

        $store = Store::create([
            'store_name' => 'Nova Games',
            'slug' => 'nova-games',
            'admin_email' => 'nova@example.com',
            'superadmin' => ! Store::where('superadmin', true)->exists(),
            'ref_code' => 'NOVA2027',
        ]);
        $accounts = collect(self::GAMES)->map(fn (array $game, int $i) => $this->createAccount($store, $i + 1, ...$game));

        $customer = Customer::create(['name' => 'demo', 'username' => 'demo', 'password' => 'demo-password']);
        $this->createKeys($keys, $store, $customer, $accounts);
        $this->createDealers($keys, $store, $accounts);
        $this->createPageContent($store);

        $this->command?->info('Store page: '.url('/nova-games').' | panel login: nova@example.com | customer login: demo / demo-password | key: NOVA-DEMO');
    }

    private function createAccount(Store $store, int $number, string $title, string $cover, string $platform, string $otpType, bool $public): Account
    {
        $username = 'nova_'.str_replace('-', '', $cover).sprintf('%02d', $number);

        return $store->accounts()->create([
            'title' => $title,
            'username' => $username,
            'steam_password' => 'demo-pass-'.$number,
            'platform_name' => $platform,
            'otp_type' => $otpType,
            'email' => $otpType === 'email' ? $username.'@example.com' : null,
            'password' => $otpType === 'email' ? 'demo-mail-pass' : null,
            'has_rockstar' => $otpType === 'totp',
            'rockstar_secret' => $otpType === 'totp' ? 'JBSWY3DPEHPK3PXP' : null,
            'custom_cover_url' => "/img/covers/{$cover}.svg",
            'show_for_all' => $public,
            'min_tier' => $public ? null : 'silver',
            'notes' => 'Switch Steam to offline mode after signing in. Do not change the password or the email of the account.',
        ]);
    }

    private function createKeys(KeyService $keys, Store $store, Customer $customer, $accounts): void
    {
        // Müşterinin denemesi için: üç oyun hakkı, biri boş
        $demo = $keys->generate($store, 1, $accounts[4]->id, 'NOVA', ['max_accounts' => 3, 'end_date' => 90])->first();
        $demo->update(['use_key' => 'NOVA-DEMO', 'customer_id' => $customer->id, 'first_use' => now()->subDays(20)]);
        $keys->bind($demo, $accounts[0]->id);

        foreach ([0 => 9, 1 => 12, 2 => 5, 3 => 3, 4 => 4, 6 => 2] as $index => $count) {
            foreach ($keys->generate($store, $count, $accounts[$index]->id, 'NOVA', ['end_date' => 90]) as $i => $key) {
                $this->markUsed($key, now()->subDays($i * 11 + $index)->subMinutes(7 * $index + 3));
            }
        }

        $keys->generate($store, 6, null, 'NOVA', ['max_accounts' => 2, 'end_date' => 30]);

        foreach ([1, 2, 3] as $index) {
            $key = $keys->generate($store, 1, $accounts[$index]->id, 'NOVA')->first();
            $key->update(['customer_id' => $customer->id]);
            $this->markUsed($key, now()->subDays(30 * $index));
        }

        $reported = $store->licenseKeys()->whereHas('slots', fn ($slots) => $slots->where('account_id', $accounts[1]->id))->take(3)->get();

        foreach ([
            [2, 3, 1, 'I pressed the button and waited two minutes but no code showed up.', 'mert#0042', 'Discord'],
            [5, 2, 2, 'The game closes my session and says it is open on another device.', 'ece@example.com', 'Nova Games'],
            [3, 1, 3, 'I signed in but I cannot see the game.', 'onur@example.com', 'Marketplace'],
        ] as $i => [$problem, $urgency, $status, $description, $contact, $source]) {
            $report = new AccountReport([
                'store_id' => $store->id, 'account_id' => $accounts[1]->id, 'use_key' => $reported[$i]->use_key,
                'problem' => $problem, 'urgency' => $urgency, 'status' => $status,
                'description' => $description, 'contact' => $contact, 'purchase_source' => $source,
            ]);
            $report->created_at = now()->subHours($i * 30 + 1);
            $report->save();
        }
    }

    private function markUsed(LicenseKey $key, $date): void
    {
        $key->update(['first_use' => $date, 'last_ip' => '203.0.113.24']);
        $key->slots()->update(['last_code' => 'R7K2M', 'last_code_get' => $date]);
    }

    private function createDealers(KeyService $keys, Store $store, $accounts): void
    {
        foreach ([['Pixel Shop', 'pixel', 'gold', 1000, 25], ['Anka Digital', 'anka', 'bronze', 20, 20]] as [$name, $slug, $tier, $limit, $used]) {
            $dealer = $store->dealers()->create([
                'store_name' => $name, 'slug' => $slug, 'admin_email' => $slug.'@example.com',
                'tier' => $tier, 'max_generate' => $limit,
            ]);

            foreach ($accounts->take(4) as $account) {
                $dealer->accountAccess()->create(['account_id' => $account->id, 'enabled' => true, 'max_keys' => 500]);
            }

            $keys->generate($dealer, $used, $accounts[0]->id, $slug);
        }

        DealerApplication::create([
            'ref_code' => 'NOVA2026', 'invited_by_store_id' => $store->id, 'store_name' => 'Blue Joystick',
            'admin_email' => 'blue@example.com', 'message' => 'I sell on my Discord server, we have 1,200 members.', 'status' => 'pending',
        ]);
    }

    private function createPageContent(Store $store): void
    {
        foreach ([
            ['Ece T.', 5, 'The code arrived in ten seconds, even at three in the morning.'],
            ['Onur B.', 5, 'One account had a problem, I reported it and they replaced it the same day.'],
            ['Selin A.', 4, 'Easy to set up. Remember to switch to offline mode.'],
        ] as [$name, $rating, $text]) {
            $store->reviews()->create(['reviewer_name' => $name, 'rating' => $rating, 'review_text' => $text]);
        }

        $store->events()->create(['title' => 'New Year sale', 'content' => "All games are discounted until January 7.\nAsk us for the price list."]);

        $reward = PredefinedEvent::whereNotNull('reward_threshold')->firstOrFail();
        StorePredefinedEvent::create(['store_id' => $store->id, 'predefined_event_id' => $reward->id, 'enabled' => true]);

        Notification::create(['title' => 'Steam maintenance', 'content' => 'Steam is under maintenance tonight from 02:00 to 04:00. Codes may arrive late.', 'public' => true, 'status' => true]);
    }
}

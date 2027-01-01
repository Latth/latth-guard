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
 * Uygulamayı denemek için örnek veriler. Hesaplar uydurmadır; kapaklar Steam'den gelir.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    // ad, Steam numarası, kod e-postayla mı geliyor, herkese açık mı, istediği ikinci hesap
    private const GAMES = [
        ['Cyberpunk 2077', 1091500, true, true],
        ['ELDEN RING', 1245620, true, true],
        ['Forza Horizon 5', 1551360, false, true],
        ['Hogwarts Legacy', 990080, false, true],
        ['Grand Theft Auto V', 271590, true, true, 'Rockstar'],
        ["Baldur's Gate 3", 1086940, true, false],
        ['The Witcher 3: Wild Hunt', 292030, true, false],
        ['EA SPORTS FC 25', 2669320, false, true, 'EA App'],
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

    private function createAccount(Store $store, int $number, string $title, int $appId, bool $emailCode, bool $public, ?string $second = null): Account
    {
        $username = sprintf('nova_player%02d', $number);

        $account = $store->accounts()->create([
            'title' => $title,
            'username' => $username,
            'steam_password' => 'demo-pass-'.$number,
            'platform_name' => 'Steam',
            'email_code' => $emailCode,
            'mailbox_id' => $emailCode ? $store->mailboxes()->firstOrCreate(['email' => 'codes@example.com'], ['password' => 'demo-mail-pass'])->id : null,
            'steam_app_id' => (string) $appId,
            'show_for_all' => $public,
            'min_tier' => $public ? null : 'silver',
            'notes' => 'Switch Steam to offline mode after signing in. Do not change the password or the email of the account.',
        ]);

        if ($second) {
            $account->linkedLogin()->create([
                'platform_name' => $second,
                'username' => $username.'@example.com',
                'password' => 'demo-second-pass',
                'totp_code' => true,
                'totp_secret' => 'JBSWY3DPEHPK3PXP',
            ]);
        }

        return $account;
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
        $key->slots->each(fn ($slot) => $slot->codes()->create(['login' => 'main', 'type' => 'email', 'code' => 'R7K2M', 'taken_at' => $date]));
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

        $store->update(['contact_email' => 'help@example.com', 'contact_discord' => 'https://discord.gg/example', 'contact_website' => 'https://example.com']);

        $store->events()->create(['title' => 'New Year sale', 'content' => "All games are discounted until January 7.\nAsk us for the price list."]);

        $reward = PredefinedEvent::whereNotNull('reward_threshold')->firstOrFail();
        StorePredefinedEvent::create(['store_id' => $store->id, 'predefined_event_id' => $reward->id, 'enabled' => true]);

        Notification::create(['title' => 'Steam maintenance', 'content' => 'Steam is under maintenance tonight from 02:00 to 04:00. Codes may arrive late.', 'public' => true, 'status' => true]);
    }
}

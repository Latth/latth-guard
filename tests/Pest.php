<?php

use App\Models\Account;
use App\Models\ApiKey;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function makeStore(array $attributes = []): Store
{
    static $n = 0;
    $n++;

    return Store::create([
        'store_name' => 'Store '.$n,
        'slug' => 'store-'.$n,
        'admin_email' => "owner{$n}@example.test",
        ...$attributes,
    ]);
}

function makeAccount(Store $store, array $attributes = []): Account
{
    static $n = 0;
    $n++;

    // 'email' ve 'password' verilirse o posta kutusu kullanılır; email null ise kutusuz
    $email = array_key_exists('email', $attributes) ? $attributes['email'] : "mailbox{$n}@example.test";
    $password = array_key_exists('password', $attributes) ? $attributes['password'] : 'mail-pass-'.$n;
    unset($attributes['email'], $attributes['password']);

    return Account::create([
        'store_id' => $store->id,
        'mailbox_id' => $email ? $store->mailboxes()->firstOrCreate(['email' => $email], ['password' => $password])->id : null,
        'title' => 'Game '.$n,
        'username' => 'steamuser'.$n,
        'steam_password' => 'steam-pass-'.$n,
        'otp_type' => 'email',
        'has_rockstar' => 1,
        'rockstar_secret' => 'JBSWY3DPEHPK3PXP',
        'platform_name' => 'STEAM',
        'editable' => 1,
        'notes' => 'private-note-'.$n,
        ...$attributes,
    ]);
}

/** Hesap verilirse anahtara bağlı gelir. */
function makeKey(Store $store, array $attributes = [], ?Account $account = null): LicenseKey
{
    $key = LicenseKey::create([
        'store_id' => $store->id,
        'use_key' => strtoupper(bin2hex(random_bytes(9))),
        ...$attributes,
    ]);

    if ($account) {
        makeSlot($key, $account);
    }

    return $key;
}

function makeSlot(LicenseKey $key, Account $account): KeySlot
{
    return KeySlot::create([
        'license_key_id' => $key->id,
        'account_id' => $account->id,
        'used_game' => $account->title,
    ]);
}

/** Yeni API anahtarıyla istek başlıkları. */
function apiHeaders(Store $store, ?string $allowedDomain = null): array
{
    return ['Authorization' => 'Bearer '.ApiKey::issue($store, 'test', $allowedDomain)[1]];
}

/** Üst mağazanın hesabını satabilen bayi. */
function makeDealer(Store $parent, ?Account $account = null, array $attributes = [], ?int $maxKeys = null): Store
{
    $dealer = makeStore(['parent_store_id' => $parent->id, ...$attributes]);

    if ($account) {
        $dealer->accountAccess()->create(['account_id' => $account->id, 'enabled' => true, 'max_keys' => $maxKeys]);
    }

    return $dealer;
}

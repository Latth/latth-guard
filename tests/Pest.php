<?php

use App\Models\Account;
use App\Models\ApiKey;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\LinkedLogin;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use Webklex\IMAP\Facades\Client;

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
        'email_code' => true,
        'totp_code' => true,
        'totp_secret' => 'JBSWY3DPEHPK3PXP',
        'platform_name' => 'STEAM',
        'editable' => 1,
        'notes' => 'private-note-'.$n,
        ...$attributes,
    ]);
}

/** Oyunun istediği ikinci hesap: 2FA kodlu bir Rockstar girişi. */
function makeLinkedLogin(Account $account, array $attributes = []): LinkedLogin
{
    return $account->linkedLogin()->create([
        'platform_name' => 'Rockstar',
        'username' => 'second@example.test',
        'password' => 'second-pass',
        'totp_code' => true,
        'totp_secret' => 'KRSXG5CTMVRXEZLU',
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

/** Müşteri bu kodu şimdi almış gibi kaydeder. */
function takeCode(KeySlot $slot, string $login = 'main', string $type = 'email', ?string $code = 'AB12C'): void
{
    $slot->codes()->create(['login' => $login, 'type' => $type, 'code' => $code, 'taken_at' => now()]);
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

/** Posta kutusunda bu postalar varmış gibi davranır; eskiden yeniye sıralı. */
function fakeMailbox(array $mails): void
{
    $messages = collect($mails)->map(function (array $mail) {
        $message = Mockery::mock();
        $message->shouldReceive('getDate->toDate')->andReturn($mail['date'] ?? Carbon::now());
        $message->shouldReceive('getHeader->get')->andReturn($mail['type'] ?? '');
        $message->shouldReceive('getFrom->all')->andReturn([(object) ['mail' => $mail['from'] ?? 'noreply@steampowered.com']]);
        $message->shouldReceive('getTo->all')->andReturn([(object) ['mail' => $mail['to'] ?? 'someone@example.test']]);
        $message->shouldReceive('getTextBody')->andReturn($mail['text'] ?? '');
        $message->shouldReceive('getHTMLBody')->andReturn($mail['html'] ?? '');

        return $message;
    });

    $client = Mockery::mock();
    $client->shouldReceive('connect', 'disconnect');
    $client->shouldReceive('isConnected')->andReturn(true);
    // Arama ölçütlerini sunucu uygular; burada hepsi döner ki uygulamanın kendi denetimi görünsün
    $query = Mockery::mock();
    $query->shouldReceive('from', 'since', 'text', 'to')->andReturnSelf();
    $query->shouldReceive('get')->andReturn($messages);
    $client->shouldReceive('getFolder->query')->andReturn($query);
    Client::swap(Mockery::mock()->shouldReceive('make')->andReturn($client)->getMock());
}

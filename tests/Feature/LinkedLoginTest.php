<?php

use App\Models\Account;
use App\Models\LinkedLogin;
use App\Models\LoginCode;
use App\Models\Mailbox;
use App\Utils\TotpService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed();
    $this->store = makeStore();
    $this->form = ['title' => 'FC 25', 'platform_name' => 'Steam', 'username' => 'steam1', 'steam_password' => 'steam-pw', 'has_linked' => '1', 'linked_platform_name' => 'EA App', 'linked_username' => 'fc@example.test', 'linked_steam_password' => 'ea-pw'];
});

/** Müşterinin kod düğmesine basması */
function askCode($key, string $login, string $type)
{
    return test()->postJson('/customer/get-code', ['code' => $key->use_key, 'slot_id' => $key->slots()->sole()->id, 'login' => $login, 'type' => $type]);
}

test('a store saves an account with a second login', function () {
    $this->actingAs($this->store);
    $form = [...$this->form, 'linked_email_code' => '1', 'linked_mailbox_id' => 'new', 'linked_email' => 'codes@gmail.com', 'linked_password' => 'mail-pw', 'linked_totp_code' => '1', 'linked_totp_secret' => 'JBSWY3DPEHPK3PXP'];

    $this->post('/store/accounts/store-account', $form)->assertSessionHasNoErrors()->assertRedirect('/store/accounts');
    $account = Account::sole();

    expect($account->email_code)->toBeFalse()
        ->and($account->linkedLogin)->platform_name->toBe('EA App')->username->toBe('fc@example.test')->password->toBe('ea-pw')->totp_secret->toBe('JBSWY3DPEHPK3PXP')
        ->and($account->linkedLogin->codeTypes())->toBe(['email', 'totp'])
        ->and($account->linkedLogin->mailbox->email)->toBe('codes@gmail.com')
        ->and(json_encode(DB::table('linked_logins')->get()))->not->toContain('ea-pw')->not->toContain('JBSWY3DP');

    $this->get("/store/accounts/{$account->id}/edit")->assertOk()->assertSee('fc@example.test')->assertSee('EA App');
    $this->get('/store/accounts?search=fc@example')->assertSee('FC 25')->assertSee('codes@gmail.com');
    $this->get('/store/mailboxes')->assertSee('1 account');
    expect(json_decode($this->get('/store/accounts/download-json')->streamedContent(), true)[0]['linked_login'])
        ->toMatchArray(['platform_name' => 'EA App', 'password' => 'ea-pw', 'mailbox_email' => 'codes@gmail.com', 'mailbox_password' => 'mail-pw']);

    // Kapatılınca ikinci giriş silinir, kutu kalır
    $this->put("/store/accounts/update/{$account->id}", [...$form, 'has_linked' => '0'])->assertSessionHasNoErrors();
    expect(LinkedLogin::count())->toBe(0)->and(Mailbox::count())->toBe(1);
});

test('the second login is checked like the first', function (array $fields, string $error) {
    $other = makeAccount(makeStore())->mailbox;
    $fields = array_map(fn ($value) => $value === 'other-store' ? $other->id : $value, $fields);

    $this->actingAs($this->store)->post('/store/accounts/store-account', [...$this->form, ...$fields])->assertSessionHasErrors($error);
    expect($this->store->accounts()->count())->toBe(0);
})->with([
    'no platform' => [['linked_platform_name' => ''], 'linked_platform_name'],
    'unknown platform' => [['linked_platform_name' => 'Nope'], 'linked_platform_name'],
    'the same platform twice' => [['linked_platform_name' => 'Steam'], 'linked_platform_name'],
    'no way to sign in' => [['linked_username' => ''], 'linked_username'],
    'email code without a mailbox' => [['linked_email_code' => '1'], 'linked_mailbox_id'],
    'mailbox of another store' => [['linked_email_code' => '1', 'linked_mailbox_id' => 'other-store'], 'linked_mailbox_id'],
    'email code without the address' => [['linked_email_code' => '1', 'linked_mailbox_id' => 'new', 'linked_email' => 'a@gmail.com', 'linked_password' => 'p', 'linked_username' => 'fcplayer'], 'linked_username'],
    'email code of a platform we cannot read' => [['linked_platform_name' => 'Xbox', 'linked_email_code' => '1'], 'linked_email_code'],
    '2FA without a key' => [['linked_totp_code' => '1'], 'linked_totp_secret'],
    'the first login, without its address' => [['platform_name' => 'Epic Games', 'email_code' => '1', 'mailbox_id' => 'new', 'email' => 'a@gmail.com', 'password' => 'p'], 'username'],
]);

test('a second login may have only a 2FA code', function () {
    $this->actingAs($this->store)->post('/store/accounts/store-account', [...$this->form, 'linked_username' => '', 'linked_steam_password' => '', 'linked_totp_code' => '1', 'linked_totp_secret' => 'JBSWY3DPEHPK3PXP'])->assertSessionHasNoErrors();

    $key = makeKey($this->store, account: Account::sole());
    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->get('/account-details')->assertOk()->assertSee('If the game asks for your EA account');
});

test('the customer sees both logins and gets a code for each', function () {
    $account = makeAccount($this->store, ['username' => 'gamer1']);
    makeLinkedLogin($account);
    $key = makeKey($this->store, ['refresh_get_time' => 1], $account);
    fakeMailbox([['text' => "gamer1\n\nAAA11\n"]]);

    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->get('/account-details')->assertOk()
        ->assertSeeInOrder(['Sign in to Steam', 'gamer1', 'If the game asks for your Rockstar account', 'second@example.test', 'second-pass'])
        ->assertDontSee('KRSXG5CTMVRXEZLU');

    askCode($key, 'main', 'email')->assertOk()->assertJson(['code' => 'AAA11', 'remaining_seconds' => 3600]);
    askCode($key, 'linked', 'totp')->assertOk()->assertJson(['code' => app(TotpService::class)->currentCode('KRSXG5CTMVRXEZLU'), 'codes_left' => null]);

    // Her kodun bekleme süresi ayrıdır
    askCode($key, 'linked', 'totp')->assertTooManyRequests();
    askCode($key, 'linked', 'email')->assertStatus(400);
    askCode($key, 'other', 'totp')->assertUnprocessable();
    expect(LoginCode::where('login', 'linked')->value('code'))->toBeNull();
});

test('the second login reads its code from its own mailbox', function () {
    $account = makeAccount($this->store);
    makeLinkedLogin($account, ['platform_name' => 'EA App', 'email_code' => true, 'mailbox_id' => $this->store->mailboxes()->create(['email' => 'codes@nova.test', 'password' => 'p'])->id]);
    $key = makeKey($this->store, account: $account);
    fakeMailbox([['from' => 'EA@e.ea.com', 'to' => 'second@example.test', 'text' => "Your EA Security Code:\n\n012345\n"]]);

    askCode($key, 'linked', 'email')->assertOk()->assertJson(['code' => '012345']);
    askCode($key, 'main', 'email')->assertNotFound();
});

test('a login gives no more codes than the key allows', function () {
    $account = makeAccount($this->store, ['username' => 'gamer1']);
    makeLinkedLogin($account);
    $key = makeKey($this->store, ['max_codes' => 2], $account);
    fakeMailbox([['text' => "gamer1\n\nAAA11\n"]]);

    askCode($key, 'linked', 'totp')->assertJson(['codes_left' => 1]);
    askCode($key, 'linked', 'totp')->assertJson(['codes_left' => 0]);
    askCode($key, 'linked', 'totp')->assertForbidden()->assertJsonMissingPath('code');
    $this->withHeaders(apiHeaders($this->store))->postJson('/api/get-code', ['use_key' => $key->use_key, 'login' => 'linked'])->assertForbidden();

    // Aynı posta kodunu yeniden istemek ve bulunamayan kod sayılmaz
    foreach (range(1, 3) as $ignored) {
        askCode($key, 'main', 'email')->assertJson(['code' => 'AAA11', 'codes_left' => 1]);
    }

    $this->actingAs($this->store)->get("/store/codes/{$key->id}/edit")->assertSee('Used so far: 2');
    $this->post("/store/refresh-code/{$key->id}")->assertSessionHas('success');
    askCode($key, 'linked', 'totp')->assertOk();
});

test('the store sets the code limit of a key', function () {
    $this->actingAs($this->store)->post('/store/codes/generate', ['quantity' => 1, 'max_codes' => 5])->assertSessionHasNoErrors();
    $key = $this->store->licenseKeys()->sole();
    expect($key->max_codes)->toBe(5);

    $this->put("/store/keys/update-limits/{$key->id}", ['max_accounts' => 2, 'max_codes' => ''])->assertSessionHasNoErrors();
    expect($key->fresh())->max_codes->toBeNull()->max_accounts->toBe(2);
    $this->put("/store/keys/update-limits/{$key->id}", ['max_accounts' => 2, 'max_codes' => 0])->assertSessionHasErrors('max_codes');
});

test('the api gives both logins and keeps its old fields', function () {
    $account = makeAccount($this->store, ['username' => 'gamer1', 'totp_code' => false, 'show_for_all' => 1]);
    makeLinkedLogin($account);
    $key = makeKey($this->store, account: $account);
    fakeMailbox([['text' => "gamer1\n\nAAA11\n"]]);
    $this->withHeaders(apiHeaders($this->store));
    $second = app(TotpService::class)->currentCode('KRSXG5CTMVRXEZLU');
    $body = ['use_key' => $key->use_key];

    $this->postJson('/api/auth')->assertJsonPath('accounts.0.otp_type', 'email');
    $this->postJson('/api/games')->assertJsonPath('games.0.has_rockstar', 1)->assertDontSee('second-pass');
    $details = $this->postJson('/api/account-details', $body)->assertOk()
        ->assertJsonPath('account.steam_password', $account->steam_password)->assertJsonPath('account.otp_type', 'email')->assertJsonPath('account.has_rockstar', 1)
        ->assertJsonPath('account.logins.1', ['id' => 'linked', 'platform' => 'Rockstar', 'username' => 'second@example.test', 'password' => 'second-pass', 'codes' => ['totp']]);
    expect($details->getContent())->not->toContain('KRSXG5')->not->toContain($account->mailbox->email);

    $this->postJson('/api/get-guard-code', $body)->assertJson(['code' => 'AAA11']);
    $this->postJson('/api/get-2fa-code', $body)->assertJson(['code' => $second]);
    $this->postJson('/api/get-code', $body)->assertJson(['code' => 'AAA11', 'login' => 'main', 'type' => 'email']);
    $this->postJson('/api/get-code', [...$body, 'login' => 'linked'])->assertJson(['code' => $second, 'type' => 'totp']);
    $this->postJson('/api/get-code', [...$body, 'login' => 'x'])->assertUnprocessable();
});

test('public pages never get the second login', function () {
    $account = makeAccount($this->store, ['show_for_all' => 1]);
    makeLinkedLogin($account);
    $key = makeKey($this->store);

    $this->get("/{$this->store->slug}")->assertOk()->assertDontSee('second@example.test');
    $this->get("/{$this->store->slug}/games")->assertOk()->assertDontSee('second@example.test');
    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->get('/game-select')->assertOk()->assertDontSee('second@example.test')->assertDontSee('second-pass');
    expect($account->fresh()->load('linkedLogin')->toJson())->not->toContain('second')
        ->and($account->onlyGameDetails()->linkedLogin)->toBeNull();
});

test('steam tells which second account a game needs', function (array $game, ?string $platform) {
    Http::fake(['store.steampowered.com/*' => Http::response(['7' => ['success' => true, 'data' => $game]])]);

    $this->getJson('/api/steam-login?app=7')->assertOk()->assertExactJson(['platform' => $platform]);
})->with([
    'GTA V' => [['ext_user_account_notice' => 'Rockstar Games (Supports Linking to Steam Account)'], 'Rockstar'],
    'FC 25' => [['ext_user_account_notice' => 'EA Account '], 'EA App'],
    'FC 26' => [['drm_notice' => 'EA online activation and EA app software installation and background use required.'], 'EA App'],
    'Assassin\'s Creed' => [['ext_user_account_notice' => 'Ubisoft Connect account (Supports Linking to Steam Account)', 'drm_notice' => 'Denuvo Anti-tamper'], 'Ubisoft Connect'],
    'no second account' => [['drm_notice' => 'Denuvo Anti-tamper'], null],
]);

test('an error at steam leaves the form usable', function () {
    Http::fake(['*' => Http::response('', 500)]);

    $this->getJson('/api/steam-login?app=7')->assertOk()->assertExactJson(['platform' => null]);
});

test('existing accounts and codes are moved by the migration', function () {
    // Kendi veritabanında: MySQL'de tablo değişiklikleri testin işlemini bozar
    config(['database.connections.move' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
    $default = DB::getDefaultConnection();

    try {
        $this->artisan('migrate', ['--database' => 'move'])->assertSuccessful();
        DB::setDefaultConnection('move');
        $migration = require base_path('database/migrations/2027_01_01_000011_create_linked_logins_tables.php');
        $migration->down();

        DB::table('stores')->insert(['id' => 1, 'store_name' => 'S', 'slug' => 's', 'admin_email' => 's@example.test']);
        DB::table('platforms')->insert(['name' => 'Steam', 'slug' => 'steam']);
        foreach ([
            ['both', 'Rockstar', 'email', true, 'SECRET-1'],
            ['guard', 'STEAM', 'email', false, null],
            ['app', 'Rockstar', 'totp', true, 'SECRET-2'],
            ['off', 'Epic Games', 'none', false, 'SECRET-3'],
        ] as $i => [$name, $platform, $type, $has, $secret]) {
            DB::table('accounts')->insert(['id' => $i + 1, 'store_id' => 1, 'username' => $name, 'platform_name' => $platform, 'otp_type' => $type, 'has_rockstar' => $has, 'rockstar_secret' => $secret]);
            DB::table('license_keys')->insert(['id' => $i + 1, 'store_id' => 1, 'use_key' => "K{$i}"]);
            DB::table('key_slots')->insert(['id' => $i + 1, 'license_key_id' => $i + 1, 'account_id' => $i + 1, ...$has ? ['rockstar_last_used' => '2027-01-01 11:00:00'] : [], ...$type === 'email' ? ['last_code' => 'AB12C', 'last_code_get' => '2027-01-01 10:00:00'] : []]);
        }
        $old = [DB::table('accounts')->orderBy('id')->get(['username', 'otp_type', 'has_rockstar', 'rockstar_secret'])->toArray(), DB::table('key_slots')->orderBy('id')->get(['last_code', 'last_code_get', 'rockstar_last_used'])->toArray()];

        $migration->up();

        $accounts = DB::table('accounts')->orderBy('id')->get(['platform_name', 'email_code', 'totp_code', 'totp_secret'])->map(fn ($row) => array_values((array) $row))->all();
        expect($accounts)->toEqual([['Steam', 1, 0, null], ['STEAM', 1, 0, null], ['Rockstar', 0, 1, 'SECRET-2'], ['Epic Games', 0, 0, 'SECRET-3']])
            ->and((array) DB::table('linked_logins')->sole())->toMatchArray(['account_id' => 1, 'platform_name' => 'Rockstar', 'username' => null, 'totp_secret' => 'SECRET-1'])
            ->and(DB::table('login_codes')->orderBy('id')->get(['key_slot_id', 'login', 'type', 'code', 'total'])->map(fn ($row) => array_values((array) $row))->all())
            ->toEqual([[1, 'main', 'email', 'AB12C', 1], [1, 'linked', 'totp', null, 1], [2, 'main', 'email', 'AB12C', 1], [3, 'main', 'totp', null, 1]])
            ->and(DB::table('platforms')->pluck('name')->all())->toContain('EA App', 'Ubisoft Connect');

        $migration->down();
        expect([DB::table('accounts')->orderBy('id')->get(['username', 'otp_type', 'has_rockstar', 'rockstar_secret'])->toArray(), DB::table('key_slots')->orderBy('id')->get(['last_code', 'last_code_get', 'rockstar_last_used'])->toArray()])->toEqual($old);
    } finally {
        DB::setDefaultConnection($default);
    }
});

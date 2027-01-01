<?php

use App\Exceptions\KeyException;
use App\Models\Account;
use App\Services\SteamGuardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['guard.mailbox.microsoft_client_id' => 'client-id']);
    $this->store = makeStore();
    $this->account = makeAccount($this->store, ['username' => 'gamer1', 'email' => 'gamer1@hotmail.com', 'password' => null]);
});

/** Microsoft'un token ve posta yanıtları; postalar yeniden eskiye. */
function fakeMicrosoft(array $mails = [], array $token = ['access_token' => 'access', 'refresh_token' => 'new-token'], int $status = 200): void
{
    Http::preventStrayRequests();
    Http::fake([
        '*/devicecode' => Http::response(['device_code' => 'secret-device-code', 'user_code' => 'ABC123', 'verification_uri' => 'https://microsoft.com/link', 'expires_in' => 900, 'interval' => 5]),
        '*/token' => Http::response($token, $status),
        '*/v1.0/me?*' => Http::response(['mail' => null, 'userPrincipalName' => 'gamer1@hotmail.com']),
        '*/mailFolders/inbox/messages*' => Http::response(['value' => array_map(fn ($id) => ['id' => "m{$id}"], array_keys($mails))]),
        ...collect($mails)->mapWithKeys(fn ($mail, $id) => ["*/messages/m{$id}?*" => Http::response($mail)])->all(),
    ]);
}

function steamMail(string $html, ?array $headers = []): array
{
    return ['body' => ['content' => $html], ...($headers === null ? [] : ['internetMessageHeaders' => $headers])];
}

function connected(Account $account, string $token = 'old-token'): Account
{
    $account->forceFill(['mailbox_token' => $token, 'mailbox_token_at' => now(), 'mailbox_address' => 'gamer1@hotmail.com'])->save();

    return $account;
}

test('a store connects a mailbox with the code flow', function () {
    fakeMicrosoft();
    $this->actingAs($this->store);
    $url = "/store/accounts/{$this->account->id}/microsoft";

    $this->postJson($url.'/check')->assertJson(['status' => 'expired']);
    $start = $this->postJson($url)->assertOk()->assertJson(['code' => 'ABC123', 'url' => 'https://microsoft.com/link']);
    expect($start->getContent())->not->toContain('secret-device-code');

    $this->postJson($url.'/check')->assertJson(['status' => 'connected', 'address' => 'gamer1@hotmail.com']);

    expect($this->account->fresh()->mailbox_token)->toBe('new-token')
        ->and(DB::table('accounts')->value('mailbox_token'))->not->toContain('new-token');
    Http::assertSent(fn ($request) => ($request['device_code'] ?? '') === 'secret-device-code' && $request['client_id'] === 'client-id');
    $this->get("/store/accounts/{$this->account->id}/edit")->assertOk()->assertDontSee('new-token');
});

test('the answers of microsoft are passed on', function (string $error, string $status) {
    fakeMicrosoft(token: ['error' => $error], status: 400);
    $url = "/store/accounts/{$this->account->id}/microsoft";

    $this->actingAs($this->store)->postJson($url)->assertOk();
    $this->postJson($url.'/check')->assertJson(['status' => $status]);
    expect($this->account->fresh()->mailbox_token)->toBeNull();
})->with([
    ['authorization_pending', 'pending'],
    ['authorization_declined', 'declined'],
    ['expired_token', 'expired'],
    ['invalid_client', 'failed'],
]);

test('another store cannot connect the mailbox', function () {
    fakeMicrosoft();

    $this->actingAs(makeStore())->postJson("/store/accounts/{$this->account->id}/microsoft")->assertNotFound();
    $this->postJson("/store/accounts/{$this->account->id}/microsoft/check")->assertNotFound();
    Http::assertNothingSent();
});

test('the newest login code is read from the mailbox', function () {
    fakeMicrosoft([steamMail('<p>someoneelse</p><p>XXX99</p>'), steamMail('<p>gamer1</p><p>BBB22</p>'), steamMail('<p>gamer1</p><p>AAA11</p>')]);

    expect(app(SteamGuardService::class)->latestCode(connected($this->account)))->toBe('BBB22')
        ->and($this->account->fresh()->mailbox_token)->toBe('new-token');
    Http::assertSent(fn ($request) => str_contains(urldecode($request->url()), "address eq 'noreply@steampowered.com'"));
});

test('mails that could hand over the account are never used', function (array $mail) {
    fakeMicrosoft([$mail]);

    expect(fn () => app(SteamGuardService::class)->latestCode(connected($this->account)))->toThrow(KeyException::class, 'No guard code found');
})->with([
    'recovery header' => [fn () => steamMail('<p>gamer1</p><p>AAA11</p>', [['name' => 'X-Steam-Message-Type', 'value' => 'CAccountRecoveryCode']])],
    'recovery link' => [fn () => steamMail('<p>gamer1</p><p>AAA11</p><a href="https://x.test/changepassword">Go</a>')],
    'no headers' => [fn () => steamMail('<p>gamer1</p><p>AAA11</p>', null)],
]);

test('a lost connection is shown to the store', function () {
    fakeMicrosoft(token: ['error' => 'invalid_grant'], status: 400);

    expect(fn () => app(SteamGuardService::class)->latestCode(connected($this->account)))->toThrow(KeyException::class, 'cannot be read');
    expect($this->account->fresh()->mailbox_token)->toBeNull();
    $this->actingAs($this->store)->get('/store/accounts')->assertSee('Connect the mailbox');
    $this->get("/store/accounts/{$this->account->id}/edit")->assertSee('was lost');
});

test('a microsoft error does not drop the connection', function () {
    fakeMicrosoft(token: ['error' => 'temporarily_unavailable'], status: 503);

    expect(fn () => app(SteamGuardService::class)->latestCode(connected($this->account)))->toThrow(KeyException::class, 'Could not fetch');
    expect($this->account->fresh()->mailbox_token)->toBe('old-token');
});

test('a new email address needs a new connection', function () {
    connected($this->account)->update(['email' => 'other@hotmail.com']);
    expect($this->account->fresh()->mailbox_token)->toBeNull()->and($this->account->mailbox_address)->toBeNull();
});

test('a saved hotmail account leads to the connection step', function () {
    $form = ['title' => 'Game', 'username' => 'u', 'email' => 'a@hotmail.com', 'otp_type' => 'email'];

    $this->actingAs($this->store)->post('/store/accounts/store-account', $form)->assertSessionHasNoErrors()->assertRedirectContains('/edit#mailbox');
});

test('the dashboard keeps unused connections alive', function () {
    fakeMicrosoft();
    connected($this->account)->forceFill(['mailbox_token_at' => now()->subDays(40)])->save();

    $this->actingAs($this->store)->get('/store/dashboard')->assertOk();
    expect($this->account->fresh()->mailbox_token)->toBe('new-token');
});

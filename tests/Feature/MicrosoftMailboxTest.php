<?php

use App\Exceptions\KeyException;
use App\Models\Account;
use App\Models\Mailbox;
use App\Services\SteamGuardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['guard.mailbox.microsoft_client_id' => 'client-id']);
    $this->store = makeStore();
    $this->account = makeAccount($this->store, ['username' => 'gamer1', 'email' => 'gamer1@hotmail.com', 'password' => null]);
    $this->mailbox = $this->account->mailbox;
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
    $account->mailbox->forceFill(['token' => $token, 'token_at' => now(), 'address' => 'gamer1@hotmail.com'])->save();

    return $account;
}

test('a store connects a mailbox with the code flow', function () {
    fakeMicrosoft();
    $this->actingAs($this->store);
    $url = "/store/mailboxes/{$this->mailbox->id}/microsoft";

    $this->postJson($url.'/check')->assertJson(['status' => 'expired']);
    $start = $this->postJson($url)->assertOk()->assertJson(['code' => 'ABC123', 'url' => 'https://microsoft.com/link']);
    expect($start->getContent())->not->toContain('secret-device-code');

    $this->postJson($url.'/check')->assertJson(['status' => 'connected', 'address' => 'gamer1@hotmail.com']);

    expect($this->mailbox->fresh()->token)->toBe('new-token')
        ->and(DB::table('mailboxes')->value('token'))->not->toContain('new-token');
    Http::assertSent(fn ($request) => ($request['device_code'] ?? '') === 'secret-device-code' && $request['client_id'] === 'client-id');
    $this->get("/store/mailboxes/{$this->mailbox->id}/edit")->assertOk()->assertDontSee('new-token');
});

test('the answers of microsoft are passed on', function (string $error, string $status) {
    fakeMicrosoft(token: ['error' => $error], status: 400);
    $url = "/store/mailboxes/{$this->mailbox->id}/microsoft";

    $this->actingAs($this->store)->postJson($url)->assertOk();
    $this->postJson($url.'/check')->assertJson(['status' => $status]);
    expect($this->mailbox->fresh()->token)->toBeNull();
})->with([
    ['authorization_pending', 'pending'],
    ['authorization_declined', 'declined'],
    ['expired_token', 'expired'],
    ['invalid_client', 'failed'],
]);

test('another store cannot connect the mailbox', function () {
    fakeMicrosoft();

    $this->actingAs(makeStore())->postJson("/store/mailboxes/{$this->mailbox->id}/microsoft")->assertNotFound();
    $this->postJson("/store/mailboxes/{$this->mailbox->id}/microsoft/check")->assertNotFound();
    Http::assertNothingSent();
});

test('the newest login code is read from the mailbox', function () {
    fakeMicrosoft([steamMail('<p>someoneelse</p><p>XXX99</p>'), steamMail('<p>gamer1</p><p>BBB22</p>'), steamMail('<p>gamer1</p><p>AAA11</p>')]);

    expect(app(SteamGuardService::class)->latestCode(connected($this->account)))->toBe('BBB22')
        ->and($this->mailbox->fresh()->token)->toBe('new-token');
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
    expect($this->mailbox->fresh()->token)->toBeNull();
    $this->actingAs($this->store)->get('/store/accounts')->assertSee('Connect the mailbox');
    $this->get("/store/mailboxes/{$this->mailbox->id}/edit")->assertSee('was lost');
});

test('a microsoft error does not drop the connection', function () {
    fakeMicrosoft(token: ['error' => 'temporarily_unavailable'], status: 503);

    expect(fn () => app(SteamGuardService::class)->latestCode(connected($this->account)))->toThrow(KeyException::class, 'Could not fetch');
    expect($this->mailbox->fresh()->token)->toBe('old-token');
});

test('a new email address needs a new connection', function () {
    connected($this->account)->mailbox->update(['email' => 'other@hotmail.com']);
    expect($this->mailbox->fresh()->token)->toBeNull()->and($this->mailbox->fresh()->address)->toBeNull();
});

test('a new hotmail address leads to the connection step once', function () {
    $this->actingAs($this->store);
    $form = ['title' => 'Game', 'username' => 'u', 'otp_type' => 'email'];

    $response = $this->post('/store/accounts/store-account', [...$form, 'mailbox_id' => 'new', 'email' => 'A@hotmail.com'])->assertSessionHasNoErrors();
    $mailbox = Mailbox::firstWhere('email', 'a@hotmail.com');
    $response->assertRedirect("/store/mailboxes/{$mailbox->id}/edit#mailbox");

    $other = makeAccount($this->store);
    $this->put("/store/accounts/update/{$other->id}", [...$form, 'mailbox_id' => $mailbox->id])->assertRedirect("/store/mailboxes/{$mailbox->id}/edit#mailbox");

    // Bağlandıktan sonra seçilen kutu bir daha sorulmaz
    $mailbox->forceFill(['token' => 't', 'token_at' => now()])->save();
    $this->post('/store/accounts/store-account', [...$form, 'mailbox_id' => $mailbox->id])->assertRedirect('/store/accounts');

    $this->post('/store/mailboxes', ['email' => 'b@outlook.com'])->assertSessionHasNoErrors()->assertRedirectContains('/edit#mailbox');
});

test('the dashboard keeps unused connections alive', function () {
    fakeMicrosoft();
    connected($this->account)->mailbox->forceFill(['token_at' => now()->subDays(40)])->save();

    $this->actingAs($this->store)->get('/store/dashboard')->assertOk();
    expect($this->mailbox->fresh()->token)->toBe('new-token');
});

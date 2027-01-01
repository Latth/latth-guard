<?php

use App\Exceptions\KeyException;
use App\Services\LoginMailService;

function latestCode(): string
{
    return app(LoginMailService::class)->latestCode(makeAccount(makeStore(), ['username' => 'gamer1']));
}

test('the newest login code wins', function () {
    fakeMailbox([['text' => "gamer1\n\nAAA11\n"], ['text' => "gamer1\n\nBBB22\n"]]);

    expect(latestCode())->toBe('BBB22');
});

test('mails that could hand over the account are never used', function (array $mail) {
    fakeMailbox([$mail]);

    expect(fn () => latestCode())->toThrow(KeyException::class, 'No login code found');
})->with([
    'recovery header' => [['type' => 'AccountRecoveryCode', 'text' => "gamer1\nAAA11"]],
    'password change' => [['text' => "gamer1\nAAA11\nhttps://store.steampowered.com/login/changepassword"]],
    'password change, html only' => [['html' => '<p>gamer1</p><p>AAA11</p><a href="https://x.test/changepassword">Go</a>']],
    'phone removal' => [['text' => "gamer1\nAAA11\nRemovePhone"]],
    'another account' => [['text' => "someoneelse\nAAA11"]],
    'an account with a longer name' => [['text' => "gamer10\nAAA11"]],
    'an account with a longer start' => [['text' => "my_gamer1\nAAA11"]],
    'the name in the address of the mailbox' => [['text' => "other\nAAA11\nSent to gamer1@gmail.com and gamer1+x@gmail.com, x.gamer1@gmail.com"]],
    'a sender that only looks like steam' => [['text' => "gamer1\nAAA11", 'from' => 'noreply@steampowered.com.evil.test']],
    'older than 15 minutes' => [['text' => "gamer1\nAAA11", 'date' => now()->subMinutes(16)]],
]);

test('ordinary words are not mistaken for the code', function () {
    fakeMailbox([['text' => "STEAM GUARD for gamer1\nHELLO there\n\n  C0DE5  \n\nVALVE"]]);

    expect(latestCode())->toBe('C0DE5');
});

test('the code is read from a mail that only has html', function () {
    fakeMailbox([['html' => '<style>.BLOCK{}</style><p>Dear gamer1,</p><table><tr><td>X7K2P</td></tr></table>']]);

    expect(latestCode())->toBe('X7K2P');
});

test('the customer gets the code once per wait time', function () {
    fakeMailbox([['text' => "gamer1\n\nAAA11\n"]]);
    $store = makeStore();
    $key = makeKey($store, ['refresh_get_time' => 1], makeAccount($store, ['username' => 'gamer1']));
    $form = ['code' => $key->use_key, 'slot_id' => $key->slots()->sole()->id, 'login' => 'main', 'type' => 'email'];

    $this->postJson('/customer/get-code', $form)->assertOk()->assertJson(['code' => 'AAA11', 'remaining_seconds' => 3600]);
    $this->postJson('/customer/get-code', $form)->assertTooManyRequests()->assertJsonMissingPath('code');
});

test('no code in the mailbox does not start the wait time', function () {
    fakeMailbox([]);
    $store = makeStore();
    $key = makeKey($store, ['refresh_get_time' => 1], makeAccount($store));

    $this->withHeaders(apiHeaders($store))->postJson('/api/get-guard-code', ['use_key' => $key->use_key])->assertNotFound();
    expect($key->slots()->sole()->secondsUntilCode('main', 'email'))->toBe(0);
});

test('accounts that share a mailbox get their own code', function () {
    $store = makeStore();
    $accounts = collect(['nova1', 'nova10', 'nova@old.test'])->map(fn ($name) => makeAccount($store, ['username' => $name, 'email' => 'codes@nova.test']));
    fakeMailbox([['text' => "Hello nova@old.test,\n\nCCC33\n"], ['text' => "Hello NOVA1,\n\nAAA11\n"], ['text' => "Hello nova10,\n\nBBB22\n"]]);

    expect($store->mailboxes()->count())->toBe(1)
        ->and($accounts->map(fn ($account) => app(LoginMailService::class)->latestCode($account))->all())->toBe(['AAA11', 'BBB22', 'CCC33']);
});

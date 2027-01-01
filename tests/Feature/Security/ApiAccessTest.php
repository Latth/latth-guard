<?php

use App\Models\ApiKey;
use Illuminate\Support\Facades\DB;
use Webklex\IMAP\Facades\Client;

beforeEach(function () {
    $this->mine = makeStore();
    $this->other = makeStore();
});

test('an api key cannot touch another store\'s license keys', function () {
    Client::shouldReceive('make')->never();
    $this->withHeaders(apiHeaders($this->mine));
    $account = makeAccount($this->other);
    $bound = makeKey($this->other, account: $account);
    $open = makeKey($this->other);

    foreach (['/api/account-details', '/api/get-guard-code', '/api/get-2fa-code'] as $url) {
        $this->postJson($url, ['use_key' => $bound->use_key])
            ->assertNotFound()->assertDontSee($account->steam_password);
    }
    $this->postJson('/api/attach-game', ['use_key' => $open->use_key, 'account_id' => $account->id])->assertNotFound();
    $this->postJson('/api/create-key', ['account_id' => $account->id])->assertNotFound();

    expect($open->slots()->count())->toBe(0)->and($this->mine->licenseKeys()->count())->toBe(0);
});

test('requests without a valid key are rejected', function () {
    [$disabled, $plain] = ApiKey::issue($this->mine, 'off');
    $disabled->update(['status' => false]);

    $this->post('/api/auth')->assertUnauthorized()->assertJsonStructure(['error']);
    $this->post('/api/auth', ['api_key' => $plain])->assertUnauthorized();
    $this->withToken('nope')->post('/api/auth')->assertUnauthorized();
    $this->withToken($plain)->post('/api/auth')->assertUnauthorized();
});

test('the api key itself is never stored', function () {
    [, $plain] = ApiKey::issue($this->mine, 'site');

    expect(json_encode(DB::table('api_keys')->get()))->not->toContain($plain)
        ->and(json_encode($this->mine->apiKeys))->not->toContain('key_hash');
});

test('a key limited to a domain only works from that domain', function (?string $origin, int $status) {
    $this->withHeaders([...apiHeaders($this->mine, 'shop.test'), ...($origin ? ['Origin' => $origin] : [])])
        ->postJson('/api/auth')->assertStatus($status);
})->with([
    'same domain' => ['https://shop.test', 200],
    'subdomain' => ['https://www.shop.test:8443', 200],
    'other domain' => ['https://evil.test', 403],
    'lookalike' => ['https://evilshop.test', 403],
    'suffix' => ['https://shop.test.evil.test', 403],
    'no domain' => [null, 403],
]);

test('a disabled license key is rejected by the api', function () {
    Client::shouldReceive('make')->never();
    $this->withHeaders(apiHeaders($this->mine));
    $key = makeKey($this->mine, ['status' => 0], makeAccount($this->mine));

    foreach (['/api/account-details', '/api/get-guard-code', '/api/get-2fa-code'] as $url) {
        $this->postJson($url, ['use_key' => $key->use_key])->assertForbidden();
    }
});

test('api errors reveal no internal details', function () {
    Client::shouldReceive('make')->andThrow(new Exception('LOGIN failed for mailbox@secret-host'));
    $key = makeKey($this->mine, account: makeAccount($this->mine));

    $this->withHeaders(apiHeaders($this->mine))->postJson('/api/get-guard-code', ['use_key' => $key->use_key])
        ->assertServerError()->assertDontSee('secret-host');
});

<?php

use App\Models\ApiKey;

beforeEach(function () {
    $this->store = makeStore();
    $this->account = makeAccount($this->store, ['steam_app_id' => '730', 'show_for_all' => 1]);
    $this->withHeaders(apiHeaders($this->store));
});

test('the api lists the store and its public games', function () {
    makeAccount($this->store, ['title' => 'Exclusive', 'show_for_all' => 0]);

    $this->postJson('/api/auth')->assertOk()->assertJsonPath('accounts.1.app_id', '730')->assertJsonCount(2, 'accounts');
    $this->postJson('/api/games')->assertOk()
        ->assertJsonCount(1, 'games')->assertJsonPath('games.0.title', $this->account->title)->assertDontSee($this->account->username);
});

test('a key created through the api works right away', function () {
    $useKey = $this->postJson('/api/create-key', ['account_id' => $this->account->id, 'end_date' => 7, 'prefix' => 'web'])
        ->assertCreated()->assertJsonPath('game', $this->account->title)->json('use_key');

    expect($useKey)->toStartWith('WEB-');
    $this->postJson('/api/account-details', ['use_key' => $useKey])->assertOk()
        ->assertJsonPath('status', 'ok')
        ->assertJsonPath('account.username', $this->account->username)
        ->assertJsonPath('key.used_game', $this->account->title)
        ->assertJsonPath('key.end_date', 7);
    $this->postJson('/api/get-2fa-code', ['use_key' => $useKey])->assertOk()->assertJsonStructure(['code']);
});

test('a game attached through the api shows up for the customer and the other way round', function () {
    $key = makeKey($this->store);
    $this->postJson('/api/account-details', ['use_key' => $key->use_key])->assertOk()->assertJsonPath('status', 'no_game_attached');
    $this->postJson('/api/get-2fa-code', ['use_key' => $key->use_key])->assertConflict();

    $this->postJson('/api/attach-game', ['use_key' => $key->use_key, 'account_id' => $this->account->id])->assertOk();
    $this->postJson('/api/attach-game', ['use_key' => $key->use_key, 'account_id' => $this->account->id])->assertConflict();
    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->get('/account-details')->assertOk()->assertSee($this->account->username);

    $second = makeKey($this->store);
    $this->post('/bind-game', ['code' => $second->use_key, 'account_id' => $this->account->id]);
    $this->postJson('/api/account-details', ['use_key' => $second->use_key])->assertOk()->assertJsonPath('status', 'ok');
});

test('account_id picks the game on a key with several games', function () {
    $second = makeAccount($this->store);
    $key = makeKey($this->store, ['max_accounts' => 2], $this->account);
    makeSlot($key, $second);

    $this->postJson('/api/account-details', ['use_key' => $key->use_key])->assertJsonPath('account.id', $this->account->id)->assertJsonCount(2, 'key.games');
    $this->postJson('/api/account-details', ['use_key' => $key->use_key, 'account_id' => $second->id])->assertJsonPath('account.id', $second->id);
    $this->postJson('/api/account-details', ['use_key' => $key->use_key, 'account_id' => 999])->assertNotFound();
});

test('the wait time is shared by the site and the api', function () {
    $key = makeKey($this->store, ['refresh_get_time' => 1], $this->account);
    $this->postJson('/customer/get-code', ['code' => $key->use_key, 'slot_id' => $key->slots()->sole()->id, 'login' => 'main', 'type' => 'totp'])->assertOk();

    $response = $this->postJson('/api/get-2fa-code', ['use_key' => $key->use_key])->assertTooManyRequests();
    expect($response->json('remaining_seconds'))->toBeGreaterThan(3500)->toBeLessThanOrEqual(3600)
        ->and($response->json('error'))->toContain((string) $response->json('remaining_seconds'));

    $this->travel(61)->minutes();
    $this->postJson('/api/get-2fa-code', ['use_key' => $key->use_key])->assertOk();
});

test('invalid input gets a json error even without an accept header', function () {
    $this->post('/api/create-key', ['end_date' => 'soon'])->assertUnprocessable()->assertJsonValidationErrors(['account_id', 'end_date']);
});

test('the panel creates an api key and shows it once', function () {
    $this->actingAs($this->store)->post('/store/api-keys', ['name' => 'My bot', 'allowed_domain' => 'https://Shop.test/path'])->assertRedirect('/store/api-keys');
    $plain = session('new_api_key')['key'];
    $apiKey = ApiKey::firstWhere('name', 'My bot');

    expect($plain)->toStartWith('lg_live_')->and($apiKey->allowed_domain)->toBe('shop.test');
    $this->get('/store/api-keys')->assertOk()->assertSee($plain);
    $this->get('/store/api-keys')->assertOk()->assertDontSee($plain)->assertSee(substr($plain, -4));

    $this->withHeaders(['Authorization' => "Bearer {$plain}", 'Origin' => 'https://shop.test'])->postJson('/api/auth')->assertOk();
    expect($apiKey->fresh()->last_used_at)->not->toBeNull();

    $this->put("/store/api-keys/{$apiKey->id}/toggle");
    $this->postJson('/api/auth')->assertUnauthorized();
    $this->delete("/store/api-keys/{$apiKey->id}");
    expect($apiKey->fresh())->toBeNull();
});

test('an api key needs a name and a real domain', function () {
    $this->actingAs($this->store)->post('/store/api-keys', ['name' => '', 'allowed_domain' => 'not a domain'])
        ->assertSessionHasErrors(['name', 'allowed_domain']);
});

<?php

use App\Models\AccountReport;
use App\Models\Customer;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\PredefinedEvent;
use App\Models\StoreAccountAccess;
use App\Models\StoreEvent;
use App\Models\StorePredefinedEvent;
use Webklex\IMAP\Facades\Client;

function bindPayload($key, $account): array
{
    return ['code' => $key->use_key, 'account_id' => $account->id, 'title' => 'whatever'];
}

test('a key cannot be bound to another store\'s account', function () {
    $key = makeKey(makeStore());
    $foreign = makeAccount(makeStore());

    $this->post('/bind-game', bindPayload($key, $foreign));

    expect(KeySlot::count())->toBe(0);
});

test('a key can be bound to an account of its own store and keeps the real title', function () {
    $store = makeStore();
    $key = makeKey($store);
    $account = makeAccount($store);

    $this->post('/bind-game', bindPayload($key, $account))->assertRedirect('/account-details');

    expect(KeySlot::sole()->used_game)->toBe($account->title);
});

test('a dealer key can only be bound to accounts the dealer may sell', function () {
    $parent = makeStore(['superadmin' => true]);
    $dealer = makeStore(['parent_store_id' => $parent->id]);
    $allowed = makeAccount($parent);
    $disabled = makeAccount($parent);
    $unlisted = makeAccount($parent);
    StoreAccountAccess::create(['store_id' => $dealer->id, 'account_id' => $allowed->id, 'enabled' => true]);
    StoreAccountAccess::create(['store_id' => $dealer->id, 'account_id' => $disabled->id, 'enabled' => false]);
    $key = makeKey($dealer, ['max_accounts' => 5]);

    foreach ([$disabled, $unlisted, $allowed] as $account) {
        $this->post('/bind-game', bindPayload($key, $account));
    }

    expect(KeySlot::pluck('account_id')->all())->toBe([$allowed->id]);
});

test('an expired or disabled key cannot be bound', function (array $state) {
    $store = makeStore();
    $key = makeKey($store, $state);

    $this->post('/bind-game', bindPayload($key, makeAccount($store)));

    expect(KeySlot::count())->toBe(0);
})->with([
    'expired' => [fn () => ['first_use' => now()->subDays(5), 'end_date' => 1]],
    'disabled' => [fn () => ['status' => 0]],
]);

test('the public catalogue leaks no account data', function () {
    $store = makeStore();
    $account = makeAccount($store);

    $this->get("/{$store->slug}/games")
        ->assertOk()
        ->assertSee($account->title)
        ->assertDontSee($account->username)
        ->assertDontSee($account->mailbox->email)
        ->assertDontSee($account->notes);
});

test('an expired or disabled key shows no credentials', function (array $state) {
    $store = makeStore();
    $account = makeAccount($store);
    $key = makeKey($store, $state);
    makeSlot($key, $account);

    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])
        ->get('/account-details')
        ->assertRedirect('/')
        ->assertDontSee($account->steam_password);
})->with([
    'expired' => [fn () => ['first_use' => now()->subDays(5), 'end_date' => 1]],
    'disabled' => [fn () => ['status' => 0]],
]);

test('a valid key still shows its account', function () {
    $store = makeStore();
    $account = makeAccount($store);
    $key = makeKey($store, ['first_use' => now(), 'end_date' => 30]);
    makeSlot($key, $account);

    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])
        ->get('/account-details')
        ->assertOk()
        ->assertSee($account->username);
});

test('an expired or disabled key gets no codes', function (array $state) {
    Client::shouldReceive('make')->never();
    $store = makeStore();
    $key = makeKey($store, $state);
    $slot = makeSlot($key, makeAccount($store));

    $this->postJson('/customer/get-code', ['code' => $key->use_key, 'slot_id' => $slot->id, 'login' => 'main', 'type' => 'email'])
        ->assertForbidden()->assertJsonMissingPath('code');
    $this->postJson('/customer/get-code', ['code' => $key->use_key, 'slot_id' => $slot->id, 'login' => 'main', 'type' => 'totp'])
        ->assertForbidden()->assertJsonMissingPath('code');
})->with([
    'expired' => [fn () => ['first_use' => now()->subDays(5), 'end_date' => 1]],
    'disabled' => [fn () => ['status' => 0]],
]);

test('a valid key still gets a 2FA code', function () {
    $store = makeStore();
    $key = makeKey($store);
    $slot = makeSlot($key, makeAccount($store));

    $this->postJson('/customer/get-code', ['code' => $key->use_key, 'slot_id' => $slot->id, 'login' => 'main', 'type' => 'totp'])
        ->assertOk()->assertJsonStructure(['code']);
});

test('mail server errors are not shown to the customer', function () {
    Client::shouldReceive('make')->andThrow(new Exception('LOGIN failed for mailbox@secret-host'));
    $store = makeStore();
    $key = makeKey($store);
    $slot = makeSlot($key, makeAccount($store));

    $response = $this->postJson('/customer/get-code', ['code' => $key->use_key, 'slot_id' => $slot->id, 'login' => 'main', 'type' => 'email']);

    expect($response->assertServerError()->json('error'))->not->toBeNull()->not->toContain('secret-host');
});

test('store event content is escaped', function () {
    $store = makeStore();
    $key = makeKey($store);
    makeSlot($key, makeAccount($store));
    StoreEvent::create(['store_id' => $store->id, 'title' => 't', 'content' => "<script>alert(1)</script>\nline two", 'status' => 1]);

    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])
        ->get('/account-details')
        ->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('line two');

    $this->actingAs($store)->get('/store/events')
        ->assertOk()->assertDontSee('<script>alert(1)</script>', false);
});

test('a report is always filed under the customer\'s own key', function () {
    $store = makeStore();
    $victim = makeStore();
    $account = makeAccount($store);
    $key = makeKey($store);
    makeSlot($key, $account);

    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->post('/report-store', [
        'store_id' => $victim->id, 'use_key' => 'FAKE', 'account_id' => 999, 'urgency' => 1, 'description' => 'x',
    ]);

    $report = AccountReport::sole();
    expect((int) $report->store_id)->toBe($store->id)
        ->and($report->use_key)->toBe($key->use_key)
        ->and((int) $report->account_id)->toBe($account->id);

    $this->flushSession();
    $this->post('/report-store', ['store_id' => $victim->id, 'use_key' => 'F', 'account_id' => 1, 'urgency' => 1, 'description' => 'x']);
    expect(AccountReport::count())->toBe(1);
});

test('one earned reward can be claimed once', function () {
    $store = makeStore();
    $customer = Customer::create(['name' => 'c', 'username' => 'c', 'password' => 'secret123']);
    $event = PredefinedEvent::create(['title' => 't', 'description' => 'd', 'reward_threshold' => 1]);
    StorePredefinedEvent::create(['store_id' => $store->id, 'predefined_event_id' => $event->id, 'enabled' => true]);
    makeSlot(makeKey($store, ['customer_id' => $customer->id]), makeAccount($store));
    $this->actingAs($customer, 'customer');

    $this->post("/account/rewards/{$store->id}/claim");
    $this->post("/account/rewards/{$store->id}/claim");

    expect(LicenseKey::where('is_reward', true)->count())->toBe(1);
});

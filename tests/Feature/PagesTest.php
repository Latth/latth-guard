<?php

use App\Models\Account;
use App\Models\Customer;
use App\Models\DealerApplication;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\Notification;
use App\Models\PredefinedEvent;
use App\Models\Store;
use App\Models\StoreEvent;
use App\Models\StoreReview;

/** Her rolün sayfaları dolu veriyle açılır ve temel işlemler kayıt oluşturur. */
beforeEach(function () {
    $this->seed();
    $this->store = makeStore(['superadmin' => true]);
    $this->account = makeAccount($this->store, ['steam_app_id' => '730']);
});

test('public pages open', function () {
    makeKey($this->store, account: $this->account);
    StoreReview::create(['store_id' => $this->store->id, 'reviewer_name' => 'Ada', 'rating' => 5, 'review_text' => 'Great']);

    foreach (['/', '/account/login', '/account/register', '/dealer-application', '/store/login', '/store/verify'] as $url) {
        $this->get($url)->assertOk();
    }
    $this->get('/'.$this->store->slug)->assertOk()->assertSee('Great')->assertSee($this->account->title);
});

test('store panel pages open', function () {
    $key = makeKey($this->store, ['max_accounts' => 2, 'first_use' => now()], $this->account);
    makeLinkedLogin($this->account);
    takeCode($key->slots()->sole());
    takeCode($key->slots()->sole(), 'linked', 'totp', null);
    $this->actingAs($this->store);

    foreach (['dashboard', 'accounts', 'accounts?search=Game', 'accounts/reports?status=1', 'codes?status=expired', 'accounts/reports?search=x', 'api-keys', 'settings', 'codes', 'codes?search=A', "codes/{$key->id}/edit", "accounts/{$this->account->id}/edit", 'events', 'reviews', 'generate-codes', 'accounts/download-json'] as $page) {
        $this->get('/store/'.$page)->assertOk();
    }
    $this->get('/store/add-account')->assertOk()->assertSee('PlayStation');
});

test('super admin pages open', function () {
    $dealer = makeStore(['parent_store_id' => $this->store->id]);
    $customer = Customer::create(['name' => 'c', 'username' => 'buyer', 'password' => 'secret123']);
    makeKey($dealer, ['customer_id' => $customer->id, 'use_key' => 'BUYER-KEY']);
    $this->actingAs($this->store);

    foreach (['dashboard', 'stores', 'notifications', 'platforms', 'languages', 'languages/tr', 'languages/en?show=changed', 'themes', 'themes?settings=arena', 'dealers', "dealers/{$dealer->id}"] as $page) {
        $this->get('/superadmin/'.$page)->assertOk();
    }
    $this->get("/superadmin/stores/{$dealer->id}/customers")->assertOk()->assertSee('BUYER-KEY');
    $this->post("/superadmin/stores/{$dealer->id}/customers/{$customer->id}/reward", ['prefix' => 'GIFT'])->assertSessionHas('success');
    expect(LicenseKey::where('is_reward', true)->sole()->customer_id)->toBe($customer->id);
});

test('a store adds an account and generates keys for it', function () {
    $this->actingAs($this->store)->post('/store/accounts/store-account', [
        'title' => 'New Game', 'username' => 'newuser', 'steam_password' => 'pw', 'email_code' => '0', 'platform_name' => 'Steam',
    ])->assertSessionHas('success');
    $account = Account::where('username', 'newuser')->sole();

    $this->post('/store/codes/generate', ['quantity' => 3, 'account_id' => $account->id, 'duration_days' => 30, 'prefix' => 'ab'])
        ->assertRedirect('/store/codes');
    $this->post('/store/codes/generate', ['quantity' => 1, 'max_accounts' => 2])->assertRedirect('/store/codes');

    expect($account->store_id)->toBe($this->store->id)
        ->and(LicenseKey::where('end_date', 30)->where('use_key', 'like', 'AB-%')->count())->toBe(3)
        ->and(KeySlot::where('account_id', $account->id)->count())->toBe(3)
        ->and(LicenseKey::doesntHave('slots')->sole()->max_accounts)->toBe(2);
});

test('editing an account can take it off the public list', function () {
    $this->account->update(['show_for_all' => 1]);

    // Form işaretsiz kutu için 0 değerli gizli alan gönderir
    $this->actingAs($this->store)->put("/store/accounts/update/{$this->account->id}", [
        'title' => 'T', 'username' => 'u', 'email_code' => '0', 'show_for_all' => '0',
    ]);

    expect($this->account->fresh()->show_for_all)->toBe(0);
});

test('a customer registers, redeems a key and sees the game', function () {
    $key = makeKey($this->store);

    $this->post('/account/register', ['username' => 'buyer', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
        ->assertRedirect('/account/games');
    $this->post('/account-details', ['code' => $key->use_key])->assertRedirect('/game-select');
    $this->get('/game-select')->assertOk()->assertSee($this->account->title)->assertDontSee($this->account->username);
    $this->post('/bind-game', ['code' => $key->use_key, 'account_id' => $this->account->id, 'title' => 'x'])->assertRedirect('/account-details');
    $this->get('/account-details')->assertOk()->assertSee($this->account->username);
    $this->get('/account/games')->assertOk()->assertSee($this->account->title)->assertDontSee($this->account->username);

    expect($key->fresh()->customer_id)->toBe(Customer::sole()->id);
});

test('a customer can log in with remember me', function () {
    Customer::create(['name' => 'c', 'username' => 'buyer', 'password' => 'secret123']);

    $this->post('/account/login', ['username' => 'buyer', 'password' => 'secret123', 'remember' => '1'])
        ->assertRedirect('/account/games');
});

test('a dealer application becomes a dealer store once', function () {
    $this->store->update(['ref_code' => 'INVITE']);
    $form = ['ref_code' => 'INVITE', 'store_name' => 'Dealer', 'admin_email' => 'dealer@example.test'];
    $this->post('/dealer-application', $form)->assertSessionHas('success');
    $this->actingAs($this->store)->post('/superadmin/dealers/applications/'.DealerApplication::sole()->id.'/approve')->assertSessionHas('success');

    $dealer = Store::where('admin_email', 'dealer@example.test')->sole();
    expect($dealer->parent_store_id)->toBe($this->store->id)->and($dealer->isDealer())->toBeTrue();

    // Aynı e-posta ikinci kez mağaza olamaz
    $second = DealerApplication::create([...$form, 'invited_by_store_id' => $this->store->id, 'status' => 'pending']);
    $this->post("/superadmin/dealers/applications/{$second->id}/approve")->assertSessionHas('error');
    expect($second->fresh()->status)->toBe('pending');
});

test('a deleted notice disappears for customers', function () {
    $key = makeKey($this->store);
    makeSlot($key, $this->account);
    $notice = Notification::create(['title' => 'Maintenance tonight', 'content' => 'c', 'public' => true, 'status' => true]);
    $session = ['customer_code_info' => ['use_key' => $key->use_key]];

    $this->withSession($session)->get('/account-details')->assertSee('Maintenance tonight');
    $this->actingAs($this->store)->delete("/superadmin/notifications/{$notice->id}")->assertSessionHas('success');
    $this->withSession($session)->get('/account-details')->assertDontSee('Maintenance tonight');
});

test('events can be created, hidden and toggled', function () {
    $this->actingAs($this->store)->post('/store/events', ['title' => 'Sale', 'content' => 'c'])->assertSessionHas('success');
    $this->put('/store/events/'.StoreEvent::sole()->id.'/toggle');
    expect(StoreEvent::sole()->status)->toBeFalse();

    $event = PredefinedEvent::first();
    $this->put("/store/events/predefined/{$event->id}/toggle");
    expect($this->store->activePredefinedEvents()->count())->toBe(1);
    $this->put("/store/events/predefined/{$event->id}/toggle");
    expect($this->store->activePredefinedEvents()->count())->toBe(0);
});

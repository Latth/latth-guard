<?php

use App\Exceptions\KeyException;
use App\Mail\OtpMail;
use App\Models\AccountReport;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Services\KeyService;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->parent = makeStore(['superadmin' => true]);
    $this->account = makeAccount($this->parent);
});

test('a dealer cannot generate more keys than allowed, not even after deleting some', function () {
    $dealer = makeDealer($this->parent, attributes: ['max_generate' => 3]);
    $this->actingAs($dealer);

    $this->post('/store/codes/generate', ['quantity' => 4])->assertSessionHas('error');
    expect($dealer->licenseKeys()->count())->toBe(0);

    $this->post('/store/codes/generate', ['quantity' => 3])->assertSessionHas('success');
    $this->delete('/store/keys/'.$dealer->licenseKeys()->first()->id);
    $this->post('/store/codes/generate', ['quantity' => 1])->assertSessionHas('error');
    $this->withHeaders(apiHeaders($dealer))->postJson('/api/create-key', ['account_id' => $this->account->id])->assertForbidden();

    expect($dealer->licenseKeys()->count())->toBe(2);
});

test('the super admin sets and removes the dealer limit', function () {
    $dealer = makeDealer($this->parent, attributes: ['max_generate' => 1]);
    $this->actingAs($this->parent);

    $this->put("/superadmin/dealers/{$dealer->id}/limit", ['max_generate' => '5']);
    expect($dealer->fresh()->max_generate)->toBe(5);
    $this->put("/superadmin/dealers/{$dealer->id}/limit", ['max_generate' => '']);
    expect($dealer->fresh()->max_generate)->toBeNull();

    app(KeyService::class)->generate($dealer, 10);
    expect($dealer->licenseKeys()->count())->toBe(10);
});

test('the sales limit of an account holds for the panel, the customer and the api', function () {
    $dealer = makeDealer($this->parent, $this->account, maxKeys: 2);
    $this->actingAs($dealer);

    $this->post('/store/codes/generate', ['quantity' => 3, 'account_id' => $this->account->id])->assertSessionHas('error');
    $this->post('/store/codes/generate', ['quantity' => 2, 'account_id' => $this->account->id])->assertSessionHas('success');
    $key = makeKey($dealer);
    $this->post('/bind-game', ['code' => $key->use_key, 'account_id' => $this->account->id])->assertSessionHas('error');
    $this->withHeaders(apiHeaders($dealer))->postJson('/api/attach-game', ['use_key' => $key->use_key, 'account_id' => $this->account->id])->assertForbidden();

    expect(KeySlot::count())->toBe(2)->and($dealer->licenseKeys()->count())->toBe(3);
});

test('a dealer generates keys only for accounts it may sell', function () {
    $dealer = makeDealer($this->parent);

    expect(fn () => app(KeyService::class)->generate($dealer, 1, $this->account->id))->toThrow(KeyException::class)
        ->and(LicenseKey::count())->toBe(0)
        ->and($dealer->fresh()->generated_count)->toBe(0);
});

test('a used slot can be moved to another account and an empty one filled', function () {
    $second = makeAccount($this->parent);
    $third = makeAccount($this->parent);
    $key = makeKey($this->parent, ['max_accounts' => 2, 'refresh_get_time' => 5], $this->account);
    $slot = $key->slots()->sole();
    takeCode($slot);
    $this->actingAs($this->parent);

    $this->put("/store/keys/update-game/{$key->id}", ['slot_id' => $slot->id, 'account_id' => $second->id])->assertSessionHas('success');
    expect($slot->fresh()->account_id)->toBe($second->id)
        ->and($slot->fresh()->used_game)->toBe($second->title)
        ->and($slot->fresh()->secondsUntilCode('main', 'email'))->toBe(0);

    $this->put("/store/keys/update-game/{$key->id}", ['account_id' => $second->id])->assertSessionHas('error');
    $this->put("/store/keys/update-game/{$key->id}", ['account_id' => $third->id])->assertSessionHas('success');
    $this->put("/store/keys/update-game/{$key->id}", ['account_id' => $this->account->id])->assertSessionHas('error');
    $this->put("/store/keys/update-limits/{$key->id}", ['max_accounts' => 1])->assertSessionHasErrors('max_accounts');

    expect($key->slots()->pluck('account_id')->all())->toBe([$second->id, $third->id]);
});

test('a key can be disabled, enabled and have its wait time reset', function () {
    $key = makeKey($this->parent, ['refresh_get_time' => 5], $this->account);
    takeCode($key->slots()->sole());
    takeCode($key->slots()->sole(), 'linked', 'totp', null);
    expect($key->slots()->sole()->longestWait())->toBeGreaterThan(0);
    $this->actingAs($this->parent);

    $this->post("/store/keys/{$key->id}/toggle");
    expect($key->fresh()->isUsable())->toBeFalse();
    $this->post("/store/keys/{$key->id}/toggle");
    expect($key->fresh()->isUsable())->toBeTrue();

    $this->post("/store/refresh-code/{$key->id}");
    expect($key->slots()->sole()->longestWait())->toBe(0)->and($key->slots()->sole()->codesTaken('main'))->toBe(0);
});

test('the lifetime of a key starts when the customer first sees the account', function () {
    $key = makeKey($this->parent, ['end_date' => 1], $this->account);
    $session = ['customer_code_info' => ['use_key' => $key->use_key]];

    $this->travel(5)->days();
    $this->withSession($session)->get('/account-details')->assertOk();
    expect($key->fresh()->first_use->isToday())->toBeTrue();

    $this->travel(25)->hours();
    $this->withSession($session)->get('/account-details')->assertRedirect('/');
});

test('a store with access turned off cannot use the panel but its keys still work', function () {
    $store = makeStore();
    $key = makeKey($store, account: makeAccount($store));
    $headers = apiHeaders($store);
    $this->actingAs($store)->get('/store/dashboard')->assertOk();

    $this->actingAs($this->parent)->post("/superadmin/stores/{$store->id}/toggle")->assertSessionHas('success');

    // Açık oturum kapanır
    $this->actingAs($store->fresh())->get('/store/dashboard')->assertRedirect('/store/login');
    $this->assertGuest();

    // Yeni giriş de olmaz
    Mail::fake();
    $this->post('/store/send-code', ['admin_email' => $store->admin_email]);
    $this->post('/store/verify-otp', ['otp_code' => Mail::sent(OtpMail::class)->last()->code])->assertRedirect('/store/login')->assertSessionHasErrors('admin_email');
    $this->assertGuest();

    $this->post('/account-details', ['code' => $key->use_key])->assertRedirect('/account-details');
    $this->get('/account-details')->assertOk();
    $this->withHeaders($headers)->postJson('/api/get-2fa-code', ['use_key' => $key->use_key])->assertOk();
    $this->postJson('/api/create-key', ['account_id' => $store->accounts()->first()->id])->assertForbidden();
});

test('the super admin cannot lock itself out', function () {
    $this->actingAs($this->parent)->post("/superadmin/stores/{$this->parent->id}/toggle")->assertSessionHas('error');
    $this->delete("/superadmin/stores/{$this->parent->id}")->assertSessionHas('error');
    $this->get('/store/dashboard')->assertOk();
});

test('a report keeps its problem and urgency', function () {
    $key = makeKey($this->parent, account: $this->account);

    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])
        ->post('/report-store', ['problem_id' => 2, 'urgency' => 3, 'description' => 'No mail', 'contact' => 'me'])
        ->assertRedirect('/account-details');
    $this->actingAs($this->parent)->get('/store/accounts/reports')->assertOk()
        ->assertSee(AccountReport::PROBLEMS[2])->assertSee('Urgent');

    $this->post('/report-store', ['urgency' => 9, 'description' => str_repeat('a', 5001)])->assertSessionHasErrors(['urgency', 'description']);
});

test('a dealer sees no edit link for its parent\'s account', function () {
    $dealer = makeDealer($this->parent, $this->account);
    $key = makeKey($dealer, account: $this->account);

    $this->actingAs($dealer)->get("/store/codes/{$key->id}/edit")->assertOk()->assertDontSee("/store/accounts/{$this->account->id}/edit");
});

test('too long or wrong account fields are rejected without keeping the password in the session', function () {
    $this->actingAs($this->parent)->post('/store/accounts/store-account', [
        'title' => str_repeat('a', 256), 'username' => 'u', 'steam_password' => 'top-secret', 'email_code' => '0', 'platform_name' => 'UNKNOWN', 'custom_cover_url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors(['title', 'platform_name', 'custom_cover_url']);

    expect(json_encode(session()->all()))->not->toContain('top-secret');
});

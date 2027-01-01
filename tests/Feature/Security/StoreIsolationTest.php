<?php

use App\Models\Account;
use App\Models\AccountReport;
use App\Models\ApiKey;
use App\Models\DealerApplication;
use App\Models\LicenseKey;
use App\Models\StoreAccountAccess;
use App\Models\StoreEvent;
use App\Models\StoreReview;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->mine = makeStore();
    $this->other = makeStore();
    $this->otherAccount = makeAccount($this->other);
    $this->otherKey = makeKey($this->other, account: $this->otherAccount);
    $this->otherKey->slots()->update(['last_code' => 'AB12C', 'last_code_get' => now()]);
    $this->actingAs($this->mine);
});

test('a store cannot open another store\'s account', function () {
    $this->get("/store/accounts/{$this->otherAccount->id}/edit")
        ->assertNotFound()
        ->assertDontSee($this->otherAccount->steam_password);
});

test('a store cannot change or delete another store\'s account', function () {
    $this->put("/store/accounts/update/{$this->otherAccount->id}", [
        'title' => 'hacked', 'username' => 'hacked', 'otp_type' => 'none',
    ])->assertNotFound();
    $this->delete("/store/accounts/delete/{$this->otherAccount->id}")->assertNotFound();

    expect(Account::find($this->otherAccount->id)?->title)->toBe($this->otherAccount->title);
});

test('a store cannot open, change or delete another store\'s key', function () {
    $id = $this->otherKey->id;
    $own = makeAccount($this->mine);

    $this->get("/store/codes/{$id}/edit")->assertNotFound();
    $this->post("/store/refresh-code/{$id}")->assertNotFound();
    $this->put("/store/keys/update-game/{$id}", ['account_id' => $own->id])->assertNotFound();
    $this->put("/store/keys/update-max-accounts/{$id}", ['max_accounts' => 9])->assertNotFound();
    $this->post("/store/keys/{$id}/toggle")->assertNotFound();
    $this->delete("/store/keys/{$id}")->assertNotFound();

    $key = LicenseKey::find($id);
    expect($key)->not->toBeNull()
        ->and($key->slots()->sole()->last_code)->toBe('AB12C')
        ->and((int) $key->max_accounts)->toBe(1)
        ->and($key->slots()->sole()->account_id)->toBe($this->otherAccount->id);
});

test('a store cannot change another store\'s report', function () {
    $report = AccountReport::create([
        'store_id' => $this->other->id, 'use_key' => 'X', 'urgency' => 1, 'description' => 'd', 'status' => 1,
    ]);

    $this->post("/store/update-report-status/{$report->id}/3")->assertNotFound();
    expect((int) $report->fresh()->status)->toBe(1);
});

test('a store still manages its own records', function () {
    $account = makeAccount($this->mine);
    $key = makeKey($this->mine, account: $account);
    $report = AccountReport::create([
        'store_id' => $this->mine->id, 'use_key' => 'X', 'urgency' => 1, 'description' => 'd', 'status' => 1,
    ]);

    $this->get("/store/accounts/{$account->id}/edit")->assertOk();
    $this->get("/store/codes/{$key->id}/edit")->assertOk();
    $this->put("/store/accounts/update/{$account->id}", ['title' => 'New', 'username' => 'u', 'otp_type' => 'none'])->assertRedirect();
    $this->put("/store/keys/update-max-accounts/{$key->id}", ['max_accounts' => 3])->assertRedirect();
    $this->post("/store/update-report-status/{$report->id}/2")->assertRedirect();
    $this->delete("/store/keys/{$key->id}")->assertRedirect();
    $this->delete("/store/accounts/delete/{$account->id}")->assertRedirect();

    expect((int) $report->fresh()->status)->toBe(2)
        ->and(LicenseKey::find($key->id))->toBeNull()
        ->and(Account::find($account->id))->toBeNull();
});

test('a report status outside the known values is rejected', function () {
    $report = AccountReport::create([
        'store_id' => $this->mine->id, 'use_key' => 'X', 'urgency' => 1, 'description' => 'd', 'status' => 1,
    ]);

    $this->post("/store/update-report-status/{$report->id}/99")->assertNotFound();
});

test('a superadmin cannot handle applications or accounts that belong to another superadmin', function () {
    $me = makeStore(['superadmin' => true]);
    $rival = makeStore(['superadmin' => true]);
    $dealer = makeStore(['parent_store_id' => $me->id]);
    $rivalAccount = makeAccount($rival);
    $application = DealerApplication::create([
        'ref_code' => 'ABC', 'invited_by_store_id' => $rival->id, 'store_name' => 'D', 'admin_email' => 'd@example.test', 'status' => 'pending',
    ]);
    $this->actingAs($me);

    $this->post("/superadmin/dealers/applications/{$application->id}/approve")->assertForbidden();
    $this->post("/superadmin/dealers/applications/{$application->id}/reject")->assertForbidden();
    $this->post("/superadmin/dealers/{$dealer->id}/accounts/{$rivalAccount->id}/toggle")->assertNotFound();
    $this->put("/superadmin/dealers/{$dealer->id}/accounts/{$rivalAccount->id}/limit", ['max_keys' => 5])->assertNotFound();

    expect(StoreAccountAccess::count())->toBe(0)
        ->and($application->fresh()->status)->toBe('pending');
});

test('a store cannot change another store\'s events, reviews or api keys', function () {
    $event = StoreEvent::create(['store_id' => $this->other->id, 'title' => 't', 'content' => 'c']);
    $review = StoreReview::create(['store_id' => $this->other->id, 'reviewer_name' => 'a', 'rating' => 5, 'review_text' => 'r']);
    [$apiKey] = ApiKey::issue($this->other, 'theirs');

    $this->put("/store/events/{$event->id}/toggle")->assertNotFound();
    $this->delete("/store/events/{$event->id}")->assertNotFound();
    $this->post("/store/reviews/{$review->id}/toggle")->assertNotFound();
    $this->delete("/store/reviews/{$review->id}")->assertNotFound();
    $this->put("/store/api-keys/{$apiKey->id}/toggle")->assertNotFound();
    $this->delete("/store/api-keys/{$apiKey->id}")->assertNotFound();

    expect($event->fresh())->not->toBeNull()->and($review->fresh())->not->toBeNull()->and($apiKey->fresh()->status)->toBeTrue();
});

test('a superadmin cannot manage another superadmin\'s dealer', function () {
    $dealer = makeDealer(makeStore(['superadmin' => true]));
    $this->actingAs(makeStore(['superadmin' => true]));

    $this->get("/superadmin/dealers/{$dealer->id}")->assertForbidden();
    $this->put("/superadmin/dealers/{$dealer->id}/limit", ['max_generate' => 1])->assertForbidden();
    $this->put("/superadmin/dealers/{$dealer->id}/tier", ['tier' => 'gold'])->assertForbidden();
    $this->post("/superadmin/dealers/{$dealer->id}/bulk-access", ['action' => 'enable_all'])->assertForbidden();

    expect($dealer->fresh()->max_generate)->toBeNull();
});

test('every route that receives a store record checks its owner', function () {
    $open = collect(Route::getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'store/') && preg_match('/\{(account|mailbox|key|report|event|review|apiKey)\}/', $route->uri()))
        ->reject(fn ($route) => collect($route->gatherMiddleware())->contains(fn ($name) => str_contains($name, 'can:manage')))
        ->map->uri();

    expect($open->all())->toBe([]);
});

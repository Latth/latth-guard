<?php

use App\Models\Account;
use App\Models\AccountReport;
use App\Models\Customer;
use App\Models\CustomerReward;
use App\Models\KeySlot;
use App\Models\LicenseKey;
use App\Models\Platform;
use App\Models\PredefinedEvent;
use App\Models\Store;
use App\Models\StoreAccountAccess;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

test('every model has a table with all of its columns', function () {
    foreach (glob(app_path('Models/*.php')) as $file) {
        $model = new ('App\\Models\\'.basename($file, '.php'));

        expect(Schema::hasColumns($model->getTable(), [$model->getKeyName(), ...$model->getFillable(), ...array_keys($model->getCasts())]))
            ->toBeTrue($model::class);
    }
});

test('the migrations can be rolled back', function () {
    $this->artisan('migrate:rollback')->assertSuccessful();

    expect(Schema::hasTable('stores'))->toBeFalse()->and(Schema::hasTable('license_keys'))->toBeFalse();

    $this->artisan('migrate')->assertSuccessful();
});

test('seeding twice creates no duplicates', function () {
    $this->seed();
    $counts = [Platform::count(), PredefinedEvent::count()];
    $this->seed();

    expect([Platform::count(), PredefinedEvent::count()])->toBe($counts)->and($counts)->toBe([7, 5]);
});

test('deleting a store removes its records and frees its dealers', function () {
    $store = makeStore();
    $dealer = makeStore(['parent_store_id' => $store->id]);
    $account = makeAccount($store);
    makeSlot(makeKey($store), $account);
    $dealerKey = makeKey($dealer);
    makeSlot($dealerKey, $account);
    StoreAccountAccess::create(['store_id' => $dealer->id, 'account_id' => $account->id, 'enabled' => true]);

    $store->delete();

    expect(Account::count())->toBe(0)
        ->and(LicenseKey::pluck('id')->all())->toBe([$dealerKey->id])
        ->and(StoreAccountAccess::count())->toBe(0)
        ->and($dealer->fresh()->parent_store_id)->toBeNull();
});

test('deleting an account keeps the sales history and the reports', function () {
    $store = makeStore();
    $account = makeAccount($store);
    $key = makeKey($store, account: $account);
    AccountReport::create(['store_id' => $store->id, 'account_id' => $account->id, 'use_key' => $key->use_key, 'urgency' => 1, 'description' => 'd']);

    $account->delete();

    expect(KeySlot::sole()->only(['account_id', 'used_game']))->toBe(['account_id' => null, 'used_game' => $account->title])
        ->and(AccountReport::sole()->account_id)->toBeNull();

    // Kalan kayıtlar sayfaları bozmamalı
    $this->actingAs($store)->get('/store/accounts/reports')->assertOk()->assertSee('Deleted account')->assertSee("/store/codes/{$key->id}/edit");
    $this->withSession(['customer_code_info' => ['use_key' => $key->use_key]])->get('/account-details')->assertOk();
    $this->get('/customer/report')->assertOk();
});

test('deleting a reward key does not give the reward back', function () {
    $store = makeStore();
    $customer = Customer::create(['name' => 'c', 'username' => 'c', 'password' => 'secret123']);
    $event = PredefinedEvent::create(['title' => 't', 'description' => 'd', 'reward_threshold' => 1]);
    $key = makeKey($store, ['customer_id' => $customer->id, 'is_reward' => true]);
    CustomerReward::create(['customer_id' => $customer->id, 'store_id' => $store->id, 'predefined_event_id' => $event->id, 'reward_key_id' => $key->id]);

    $key->delete();

    expect(CustomerReward::sole()->reward_key_id)->toBeNull();
});

test('two stores cannot share a login email, slug or domain', function (string $column, string $value) {
    makeStore([$column => $value]);

    expect(fn () => makeStore([$column => $value]))->toThrow(QueryException::class)
        ->and(Store::count())->toBe(1);
})->with([['admin_email', 'same@example.test'], ['slug', 'same'], ['custom_domain', 'same.example.test']]);

<?php

use App\Models\Account;
use Illuminate\Support\Facades\Http;

test('the key page shows the covers of the newest public games', function () {
    $store = makeStore();
    makeAccount($store, ['title' => 'Old game', 'show_for_all' => 1, 'steam_app_id' => '10']);
    makeAccount($store, ['title' => 'New game', 'show_for_all' => 1, 'steam_app_id' => '20', 'username' => 'secret-user']);
    makeAccount($store, ['title' => 'New game', 'show_for_all' => 1, 'steam_app_id' => '20']);
    makeAccount($store, ['title' => 'Exclusive game', 'show_for_all' => 0, 'steam_app_id' => '30']);
    makeAccount($store, ['title' => 'No cover', 'show_for_all' => 1]);
    makeAccount(makeStore(['global_access' => false]), ['title' => 'Closed store', 'show_for_all' => 1, 'steam_app_id' => '40']);

    expect(Account::showcase(5)->pluck('title')->all())->toBe(['New game', 'Old game']);

    foreach (['/', '/account/login', '/account/register'] as $page) {
        $this->get($page)->assertOk()->assertSee('steam/apps/20/')->assertDontSee('Exclusive game')->assertDontSee('secret-user');
    }
});

test('pages open without any game', function (string $page) {
    $this->get($page)->assertOk()->assertDontSee('<img src="https', false);
})->with(['/', '/account/login', '/account/register']);

test('the game search adds the cover address', function () {
    Http::fake([
        'store.steampowered.com/*' => Http::response(['items' => [['id' => 7, 'name' => 'A'], ['id' => 8, 'name' => 'B']]]),
        'api.steampowered.com/*' => Http::response(['response' => ['store_items' => [
            ['appid' => 7, 'assets' => ['asset_url_format' => 'steam/apps/7/${FILENAME}?t=1', 'library_capsule' => 'abc/library_capsule.jpg']],
            ['appid' => 8],
        ]]]),
    ]);

    $this->actingAs(makeStore())->getJson('/api/steam-search?term=game')->assertOk()
        ->assertJsonPath('items.0.cover', 'https://shared.akamai.steamstatic.com/store_item_assets/steam/apps/7/abc/library_capsule.jpg?t=1')
        ->assertJsonPath('items.1.cover', null);
});

test('the game search works when the covers cannot be read', function () {
    Http::fake(['store.steampowered.com/*' => Http::response(['items' => [['id' => 7, 'name' => 'A']]]), 'api.steampowered.com/*' => Http::response('', 500)]);

    $this->actingAs(makeStore())->getJson('/api/steam-search?term=game')->assertOk()->assertJsonPath('items.0.name', 'A');
});

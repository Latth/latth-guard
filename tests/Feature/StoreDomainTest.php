<?php

use Illuminate\Http\Middleware\TrustProxies;

beforeEach(function () {
    config(['guard.main_domain' => 'guard.test']);
    $this->store = makeStore(['store_name' => 'Zed Games', 'slug' => 'zed', 'custom_domain' => 'zedgames.test']);
    makeAccount($this->store, ['title' => 'Only At Zed', 'show_for_all' => 1]);
});

test('a store page opens on its own address', function (string $host) {
    $this->get("http://{$host}/")->assertOk()->assertSee('Zed Games');
    $this->get("http://{$host}/games?x=1")->assertOk()->assertSee('Only At Zed');
    $this->get("http://{$host}/store/login")->assertOk();
})->with(['custom domain' => 'zedgames.test', 'subdomain' => 'zed.guard.test']);

test('the main address and unknown addresses open the key page', function (string $host) {
    $this->get("http://{$host}/")->assertOk()->assertDontSee('Zed Games');
})->with(['guard.test', 'other.test', 'unknown.guard.test']);

test('forwarded headers count only behind a trusted proxy', function () {
    $ip = fn () => $this->call('GET', '/_test/client/ip', server: ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => '198.51.100.7'])->getContent();
    Route::get('/_test/client/ip', fn () => request()->ip());

    expect($ip())->toBe('10.0.0.5');

    TrustProxies::at(['10.0.0.0/8']);
    expect($ip())->toBe('198.51.100.7');
    TrustProxies::at([]);
});

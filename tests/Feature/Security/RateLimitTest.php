<?php

test('sensitive endpoints are rate limited', function (string $url, array $payload) {
    makeStore();
    $statuses = collect(range(1, 130))->map(fn () => $this->postJson($url, $payload)->status());

    expect($statuses)->toContain(429);
})->with([
    'store login code' => ['/store/send-code', ['admin_email' => 'nobody@example.test']],
    'store login verify' => ['/store/verify-otp', ['otp_code' => '000000']],
    'customer login' => ['/account/login', ['username' => 'a', 'password' => 'b']],
    'license key check' => ['/account-details', ['code' => 'nope']],
    'steam guard' => ['/customer/get-steam-guard', ['code' => 'nope', 'slot_id' => 1]],
    'rockstar code' => ['/customer/get-rockstar-code', ['code' => 'nope', 'slot_id' => 1]],
    'dealer application' => ['/dealer-application', ['ref_code' => 'nope', 'store_name' => 'a', 'admin_email' => 'a@example.test']],
    'api' => ['/api/auth', ['api_key' => 'nope']],
]);

test('using up one limit does not lock the other pages', function () {
    foreach (range(1, 25) as $ignored) {
        $this->postJson('/customer/get-rockstar-code', ['code' => 'nope', 'slot_id' => 1]);
    }

    $this->postJson('/customer/get-rockstar-code', ['code' => 'nope', 'slot_id' => 1])->assertStatus(429);
    $this->post('/account-details', ['code' => 'nope'])->assertRedirect();
});

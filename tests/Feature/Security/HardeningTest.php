<?php

use App\Models\Customer;
use App\Models\DealerApplication;
use App\Models\Store;
use App\Utils\SqliteConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

test('every page sends the security headers', function (string $url) {
    config(['app.debug' => false]);

    $response = $this->get($url)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    expect($response->headers->get('Content-Security-Policy'))
        ->toContain("script-src 'self'", "frame-ancestors 'none'", "form-action 'self'")
        ->not->toContain("script-src 'self' 'unsafe-inline'");
})->with(['/', '/store/login', '/no/such/page', '/api/auth']);

test('pages that can show an account are not kept by the browser', function () {
    $store = makeStore();
    $key = makeKey($store, account: makeAccount($store));

    expect($this->get('/')->headers->get('Cache-Control'))->not->toContain('no-store');

    $this->post('/account-details', ['code' => $key->use_key]);
    expect($this->get('/account-details')->assertOk()->headers->get('Cache-Control'))->toContain('no-store');

    $this->flushSession();
    $this->withSession([auth()->guard('web')->getName() => $store->id]);
    expect($this->get('/store/accounts')->assertOk()->headers->get('Cache-Control'))->toContain('no-store');
});

test('a list sent instead of a text is rejected, not an error', function (string $method, string $url, string $field) {
    $this->actingAs(makeStore(['superadmin' => true]))
        ->call($method, $url, [$field => ['x']])
        ->assertBadRequest();
})->with([
    ['GET', '/store/accounts', 'search'],
    ['GET', '/store/codes', 'status'],
    ['GET', '/store/accounts/reports', 'status'],
    ['GET', '/dealer-application', 'ref'],
    ['GET', '/api/steam-search', 'term'],
    ['POST', '/store/api-keys', 'allowed_domain'],
    ['POST', '/superadmin/platforms', 'name'],
]);

test('a mail that cannot be sent does not reveal that the email is registered', function () {
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('smtp down'));
    $store = makeStore();

    $known = $this->post('/store/send-code', ['admin_email' => $store->admin_email]);
    $unknown = $this->post('/store/send-code', ['admin_email' => 'nobody@example.test']);

    expect($known->headers->get('Location'))->toBe($unknown->headers->get('Location'));
    $known->assertSessionHasNoErrors();
});

test('a customer password cannot be guessed from many addresses', function () {
    Customer::create(['name' => 'c', 'username' => 'buyer', 'password' => 'secret123']);

    foreach (range(1, 20) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post('/account/login', ['username' => 'buyer', 'password' => 'wrong']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
        ->post('/account/login', ['username' => 'buyer', 'password' => 'secret123'])
        ->assertSessionHasErrors('username');
    expect(auth('customer')->check())->toBeFalse();
});

test('an invite code works for one application only', function () {
    $store = makeStore(['superadmin' => true, 'ref_code' => 'ONCE']);
    $form = ['ref_code' => 'ONCE', 'store_name' => 'D', 'admin_email' => 'd@example.test'];

    $this->post('/dealer-application', $form)->assertSessionHas('success');
    $this->post('/dealer-application', $form)->assertSessionHas('error');

    expect(DealerApplication::count())->toBe(1)->and($store->fresh()->ref_code)->toBeNull();
});

test('an application is approved only once', function () {
    $store = makeStore(['superadmin' => true]);
    $application = DealerApplication::create([
        'ref_code' => 'X', 'invited_by_store_id' => $store->id, 'store_name' => 'D', 'admin_email' => 'd@example.test', 'status' => 'pending',
    ]);

    $this->actingAs($store)->post("/superadmin/dealers/applications/{$application->id}/approve")->assertSessionHas('success');
    $this->post("/superadmin/dealers/applications/{$application->id}/approve")->assertSessionHas('error');

    expect(Store::where('admin_email', 'd@example.test')->count())->toBe(1);
});

test('passwords passed to a function do not end up in the error log', function () {
    // Ayar kapalı başlasa da uygulama açar
    ini_set('zend.exception_ignore_args', '0');
    $this->refreshApplication();
    $fail = fn (string $password) => throw new RuntimeException('failed');

    expect(fn () => $fail('S3cret'))->toThrow(function (RuntimeException $e) {
        expect($e->getTraceAsString())->not->toContain('S3cret')
            ->and($e->getTrace()[0])->not->toHaveKey('args');
    });
});

test('two processes writing to sqlite wait for each other', function () {
    $file = tempnam(sys_get_temp_dir(), 'guard');
    $settings = [...config('database.connections.sqlite'), 'database' => $file, 'busy_timeout' => 50];
    config(['database.connections.one' => $settings, 'database.connections.two' => $settings]);
    DB::connection('one')->statement('create table migrations (id integer)');

    expect(DB::connection('one'))->toBeInstanceOf(SqliteConnection::class);

    // Yazma kilidi işlemin başında alınır; ikinci işlem okuyup sonra takılmak yerine en başta bekler
    DB::connection('one')->beginTransaction();
    $read = false;

    try {
        DB::connection('two')->transaction(function () use (&$read) {
            $read = true;
        });
    } catch (Throwable) {
        // 50 ms içinde sıra gelmedi
    }

    expect($read)->toBeFalse();

    DB::connection('one')->rollBack();
    DB::connection('two')->transaction(function () use (&$read) {
        $read = true;
    });
    expect($read)->toBeTrue();

    DB::purge('one');
    DB::purge('two');
    unlink($file);
});

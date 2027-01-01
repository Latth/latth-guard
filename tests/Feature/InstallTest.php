<?php

use App\Models\Customer;
use App\Models\LicenseKey;
use App\Models\Store;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->envDir = sys_get_temp_dir().'/guard-env-'.uniqid();
    mkdir($this->envDir);
    app()->useEnvironmentPath($this->envDir);
    app()->loadEnvironmentFrom('.env');
});

afterEach(function () {
    @unlink($this->envDir.'/.env');
    @rmdir($this->envDir);
});

test('one command writes the settings and creates the administrator', function () {
    config(['app.key' => null]);

    $this->artisan('guard:install', [
        '--name' => 'My $hop #1', '--url' => 'https://guard.example.com', '--locale' => 'tr', '--db' => config('database.default'),
        '--email' => 'admin@example.test', '--store' => 'First Store', '--no-interaction' => true,
    ])->assertSuccessful();

    $env = Dotenv\Dotenv::parse(file_get_contents($this->envDir.'/.env'));
    expect($env)->toMatchArray(['APP_NAME' => 'My $hop #1', 'APP_URL' => 'https://guard.example.com', 'APP_LOCALE' => 'tr', 'DB_CONNECTION' => config('database.default'), 'APP_DEBUG' => 'false'])
        ->and($env['APP_KEY'])->toStartWith('base64:')
        ->and(Store::sole()->only(['admin_email', 'store_name', 'slug', 'superadmin']))
        ->toBe(['admin_email' => 'admin@example.test', 'store_name' => 'First Store', 'slug' => 'first-store', 'superadmin' => true]);
});

test('installing again keeps the key and the administrator', function () {
    file_put_contents($this->envDir.'/.env', "APP_KEY=keep-me\nCUSTOM=1\n");
    makeStore(['superadmin' => true]);

    $this->artisan('guard:install', ['--email' => 'other@example.test', '--no-interaction' => true])->assertSuccessful();

    expect(file_get_contents($this->envDir.'/.env'))->toContain("APP_KEY=keep-me\nCUSTOM=1\n")
        ->and(Store::count())->toBe(1);
});

test('a wrong email or an unreachable database stops the installation', function () {
    $this->artisan('guard:install', ['--skip-env' => true, '--email' => 'nope', '--no-interaction' => true])->assertFailed();
    expect(Store::count())->toBe(0);

    $this->artisan('guard:install', ['--db' => 'oracle', '--no-interaction' => true])->assertFailed();
});

test('a login link signs in once', function () {
    $store = makeStore();
    Artisan::call('guard:login-link', ['email' => $store->admin_email]);
    preg_match('#/store/login/\w{64}#', Artisan::output(), $match);

    $this->post($match[0])->assertRedirect('/store/dashboard');
    $this->assertAuthenticatedAs($store);

    auth()->logout();
    $this->get($match[0])->assertRedirect('/store/login');
    $this->post($match[0])->assertRedirect('/store/login');
    $this->assertGuest();
});

test('opening a login link does not use it up', function () {
    $store = makeStore();
    Artisan::call('guard:login-link', ['email' => $store->admin_email]);
    preg_match('#/store/login/\w{64}#', Artisan::output(), $match);

    // Mesajlaşma uygulamasının önizlemesi, ardından kullanıcının kendisi
    foreach (range(1, 2) as $ignored) {
        $this->get($match[0])->assertOk()->assertSee($store->store_name)->assertSee('action="'.url($match[0]).'"', false);
        $this->assertGuest();
    }

    $this->post($match[0])->assertRedirect('/store/dashboard');
    $this->assertAuthenticatedAs($store);
});

test('a login link expires and is refused for closed or unknown stores', function () {
    $store = makeStore();
    Artisan::call('guard:login-link', ['email' => $store->admin_email]);
    preg_match('#/store/login/\w{64}#', Artisan::output(), $match);
    $this->travel(11)->minutes();
    $this->get($match[0])->assertRedirect('/store/login');
    $this->post($match[0])->assertRedirect('/store/login');
    $this->assertGuest();

    $store->update(['global_access' => false]);
    $this->artisan('guard:login-link', ['email' => $store->admin_email])->assertFailed();
    $this->artisan('guard:login-link', ['email' => 'nobody@example.test'])->assertFailed();
});

test('demo data fills every page and can be added only once', function () {
    $this->seed(DemoSeeder::class);
    $counts = [Store::count(), LicenseKey::count(), Customer::count()];
    $this->seed(DemoSeeder::class);

    expect([Store::count(), LicenseKey::count(), Customer::count()])->toBe($counts);

    $store = Store::firstWhere('slug', 'nova-games');
    $this->get('/nova-games')->assertOk()->assertSee('Cyberpunk 2077');
    $this->post('/account-details', ['code' => 'NOVA-DEMO'])->assertRedirect('/game-select');
    $this->actingAs($store)->get('/store/dashboard')->assertOk()->assertSee('ELDEN RING');
});

<?php

use App\Enums\Theme;
use App\Models\PredefinedEvent;
use App\Models\StoreEvent;
use App\Models\StorePredefinedEvent;
use App\Models\StoreReview;
use App\Services\ThemeService;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->admin = makeStore(['superadmin' => true, 'slug' => 'admin-store']);
});

function themes(): ThemeService
{
    return app(ThemeService::class);
}

/** Sayfada hangi tema var? */
function shownTheme(string $url): string
{
    preg_match('/data-theme="(\w+)"/', test()->get($url)->assertOk()->getContent(), $match);

    return $match[1];
}

/** İki rengin karşıtlığı (WCAG). Yazı için en az 4.5 gerekir. */
function contrast(string $one, string $two): float
{
    $light = array_map(function (string $hex) {
        $channels = array_map(fn ($part) => hexdec($part) / 255, str_split(ltrim($hex, '#'), 2));
        [$r, $g, $b] = array_map(fn ($c) => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $channels);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }, [$one, $two]);

    return (max($light) + 0.05) / (min($light) + 0.05);
}

test('every accent colour is readable', function (Theme $theme) {
    expect($theme->accents())->toHaveCount(5);

    foreach ($theme->accents() as $accent => ['ink' => $ink, 'highlight' => $highlight]) {
        expect(contrast($accent, $ink))->toBeGreaterThan(4.5, "{$theme->value}: {$ink} on {$accent}")
            ->and(contrast($highlight, $theme->ground()))->toBeGreaterThan(4.5, "{$theme->value}: {$highlight} on the ground");
    }
})->with(Theme::cases());

test('every theme has its pages, styles and picture', function (Theme $theme) {
    foreach (['home', 'store', 'account', 'code-box'] as $page) {
        expect(view()->exists("themes.{$theme->value}.{$page}"))->toBeTrue($page);
    }
    expect(public_path("images/themes/{$theme->value}.webp"))->toBeFile();

    if ($file = $theme->stylesheet()) {
        expect(base_path($file))->toBeFile()
            ->and(file_get_contents(base_path('vite.config.js')))->toContain($file)
            // Telefon çubuğunun rengi sayfanın zeminiyle aynı olmalı
            ->and(file_get_contents(base_path($file)))->toContain('--color-ground: '.$theme->ground());
    }
})->with(Theme::cases());

test('all customer pages work in every theme', function (Theme $theme, bool $full) {
    $this->seed();
    themes()->use($theme);
    $store = makeStore(['slug' => 'nova', 'contact_email' => 'help@nova.test']);
    $accounts = [];

    if ($full) {
        $accounts[] = makeAccount($store, ['title' => 'Counter-Strike', 'steam_app_id' => '730', 'show_for_all' => 1]);
        $accounts[] = makeAccount($store, ['title' => "<b>x');alert(1);//", 'platform_name' => 'Epic Games', 'custom_cover_url' => 'https://example.test/a b.webm', 'show_for_all' => 1]);
        $accounts[] = makeAccount($store, ['title' => str_repeat('Verylongname', 6), 'platform_name' => null, 'show_for_all' => 1]);
        makeLinkedLogin($accounts[1]);
        StoreReview::create(['store_id' => $store->id, 'reviewer_name' => 'Ada', 'rating' => 4, 'review_text' => 'Great shop']);
        StoreEvent::create(['store_id' => $store->id, 'title' => 'Big sale', 'content' => 'c', 'status' => true]);
        StorePredefinedEvent::create(['store_id' => $store->id, 'predefined_event_id' => PredefinedEvent::whereNotNull('reward_threshold')->value('id'), 'enabled' => true]);
    }
    $key = makeKey($store, ['max_accounts' => 4, 'first_use' => now(), 'refresh_get_time' => 2, 'max_codes' => 3]);
    collect($accounts)->each(fn ($account) => makeSlot($key, $account));

    $home = $this->get('/')->assertOk()->assertSee('name="code"', false);
    $page = $this->get('/nova')->assertOk()->assertSee('name="code"', false)->assertDontSee('<b>x', false);
    expect($home->getContent())->toContain("data-theme=\"{$theme->value}\"");

    if ($full) {
        $page->assertSee('Great shop')->assertSee('Big sale')->assertSee('Counter-Strike');
    }

    foreach (['/nova/games', '/account/login', '/account/register', '/dealer-application'] as $url) {
        expect(shownTheme($url))->toBe($theme->value, $url);
    }

    $session = ['customer_code_info' => ['use_key' => $key->use_key]];
    foreach ($accounts as $account) {
        $this->withSession($session)->get('/account-details?account='.$account->id)->assertOk()
            ->assertSee($account->username)->assertSee('help@nova.test')->assertDontSee('<b>x', false)->assertSee('codeBox(', false);
    }
    $this->withSession($session)->get('/customer/report')->assertOk();
    expect(shownTheme('/game-select'))->toBe($theme->value);
})->with(Theme::cases())->with(['full' => true, 'empty' => false]);

test('a platform has one tab, however its name is written', function () {
    themes()->use(Theme::Arena);
    $store = makeStore(['slug' => 'nova']);
    foreach (['STEAM', 'Steam', null, 'EA App'] as $platform) {
        makeAccount($store, ['platform_name' => $platform, 'steam_app_id' => '730', 'show_for_all' => 1]);
    }

    // Hepsi, EA, Steam
    expect(substr_count($this->get('/nova')->assertOk()->getContent(), 'class="platform-tab"'))->toBe(3);
});

test('the super admin chooses the theme of the site', function () {
    expect(shownTheme('/'))->toBe('plain');

    $this->actingAs($this->admin)->get('/superadmin/themes')->assertOk()->assertSee('images/themes/arena.webp');
    $this->put('/superadmin/themes/arena')->assertRedirect('/superadmin/themes')->assertSessionHas('success');
    $this->put('/superadmin/themes/unknown')->assertNotFound();

    expect(shownTheme('/'))->toBe('arena')
        ->and(shownTheme('/admin-store'))->toBe('arena')
        // Panelin görünümü değişmez
        ->and(shownTheme('/store/dashboard'))->toBe('plain')
        ->and(shownTheme('/superadmin/themes'))->toBe('plain');
    $this->get('/yok/boyle/sayfa')->assertNotFound()->assertSee('data-theme="arena"', false);
});

test('other stores cannot change the themes', function () {
    $this->actingAs(makeStore());

    $this->get('/superadmin/themes');
    $this->put('/superadmin/themes/arena');
    $this->put('/superadmin/themes/plain/options', ['accent' => '#8ccdf3', 'motion' => '0']);
    $this->put('/superadmin/themes/stores');

    expect(themes()->site())->toBe(Theme::Plain)
        ->and(themes()->storesChoose())->toBeFalse()
        ->and(themes()->options(Theme::Plain))->toBe(['accent' => '#ffc845', 'motion' => true]);
});

test('every theme keeps its own settings', function () {
    $this->actingAs($this->admin);
    $this->put('/superadmin/themes/arena/options', ['accent' => '#35d07f', 'motion' => '0'])->assertSessionHas('success');
    // Başka temanın rengi ve serbest yazı kabul edilmez: değer sayfanın stiline yazılır
    foreach (['#355fef', 'red;}body{display:none', '', ['#35d07f']] as $accent) {
        $this->from('/superadmin/themes')->put('/superadmin/themes/arena/options', ['accent' => $accent, 'motion' => '1']);
    }

    expect(themes()->options(Theme::Arena))->toBe(['accent' => '#35d07f', 'motion' => false])
        ->and(themes()->options(Theme::Stage))->toBe(['accent' => '#355fef', 'motion' => true]);

    $this->put('/superadmin/themes/arena');
    $this->get('/')->assertSee('--color-brass: #35d07f', false)->assertSee('data-motion="off"', false);
    $this->get('/superadmin/themes')->assertDontSee('data-motion="off"', false);
    $this->get('/superadmin/themes?settings=stage')->assertOk()->assertSee(route('superadmin.themes.options', 'stage'));
});

test('a store uses its own theme only while this is allowed', function () {
    $store = makeStore(['slug' => 'nova']);
    $key = makeKey($store, account: makeAccount($store));
    $session = ['customer_code_info' => ['use_key' => $key->use_key]];
    $save = fn (?string $theme) => $this->actingAs($store)->put('/store/settings', ['store_name' => 'Nova', 'slug' => 'nova', 'theme' => $theme]);

    $save('arena')->assertSessionHas('success');
    $this->get('/store/settings')->assertDontSee('name="theme"', false);
    expect($store->fresh()->theme)->toBeNull();

    themes()->letStoresChoose(true);
    $this->get('/store/settings')->assertSee('name="theme"', false);
    $save('unknown')->assertSessionHasErrors('theme');
    $save('arena')->assertSessionHasNoErrors();
    auth()->logout();

    expect(shownTheme('/nova'))->toBe('arena')
        ->and(shownTheme('/nova/games'))->toBe('arena')
        ->and(shownTheme('/admin-store'))->toBe('plain')
        ->and(shownTheme('/'))->toBe('plain');
    $this->withSession($session);
    expect(shownTheme('/account-details'))->toBe('arena')->and(shownTheme('/customer/report'))->toBe('arena');

    // Kapatılınca site teması görünür; mağazanın seçimi silinmez
    themes()->letStoresChoose(false);
    expect(shownTheme('/nova'))->toBe('plain');
    $save(null);
    expect($store->fresh()->theme)->toBe('arena');

    themes()->letStoresChoose(true);
    $save(null);
    expect($store->fresh()->theme)->toBeNull();
});

test('a preview is only visible to the person who started it', function () {
    $store = makeStore(['slug' => 'nova']);

    $this->post('/store/theme-preview/stage')->assertRedirect('/store/login');
    $this->actingAs($store)->post('/store/theme-preview/stage')->assertRedirect('/nova');
    $this->get('/nova')->assertSee('data-theme="stage"', false)->assertSee('preview-bar');
    expect(shownTheme('/store/dashboard'))->toBe('plain')->and(themes()->site())->toBe(Theme::Plain);

    $this->delete('/store/theme-preview')->assertRedirect('/store/settings');
    $this->get('/nova')->assertSee('data-theme="plain"', false)->assertDontSee('preview-bar');

    // Oturumu kapatan kişi önizlemeyi görmez
    $this->post('/store/theme-preview/arena');
    auth()->logout();
    expect(shownTheme('/nova'))->toBe('plain');

    $this->actingAs($this->admin)->withSession([ThemeService::PREVIEW => 'arena'])->delete('/store/theme-preview')->assertRedirect('/superadmin/themes');
});

test('pages still open before the update of the database has run', function () {
    Schema::drop('settings');

    expect(shownTheme('/'))->toBe('plain');
});

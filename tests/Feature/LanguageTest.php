<?php

use App\Models\AccountReport;
use App\Models\LicenseKey;
use App\Models\PredefinedEvent;
use Illuminate\Support\Facades\File;

/** Koddaki çevrilebilir metinler. Metnin kendisi aynı zamanda İngilizcesidir. */
function translatableTexts(): array
{
    $files = [...File::allFiles(app_path()), ...File::allFiles(resource_path('views')), ...File::files(base_path('bootstrap'))];
    $texts = [...AccountReport::PROBLEMS, ...AccountReport::URGENCIES];

    foreach ($files as $file) {
        preg_match_all("/(?:__|trans_choice|new self|new KeyException)\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", $file->getContents(), $matches);
        $texts = [...$texts, ...array_map(stripslashes(...), $matches[1])];
    }

    return array_unique($texts);
}

test('every text has a translation in each language', function (string $file) {
    $this->seed();
    $translations = json_decode(File::get($file), true, flags: JSON_THROW_ON_ERROR);
    $texts = [...translatableTexts(), ...PredefinedEvent::pluck('title'), ...PredefinedEvent::pluck('description')];

    expect(array_values(array_diff($texts, array_keys($translations))))->toBe([])
        ->and(array_values(array_diff(array_keys($translations), $texts)))->toBe([]);
})->with(fn () => glob(__DIR__.'/../../lang/*.json'));

test('translations keep the placeholders', function (string $file) {
    foreach (json_decode(File::get($file), true) as $text => $translation) {
        preg_match_all('/:[a-z]+/', $text, $expected);
        preg_match_all('/:[a-z]+/', $translation, $actual);

        expect(collect($actual[0])->unique()->sort()->values()->all())
            ->toBe(collect($expected[0])->unique()->sort()->values()->all(), $text);
    }
})->with(fn () => glob(__DIR__.'/../../lang/*.json'));

test('visitors can switch between the listed languages only', function () {
    $this->get('/')->assertSee('Enter your key, start playing.');

    $this->get('/lang/tr')->assertRedirect();
    $this->get('/')->assertSee('Anahtarını gir, oyuna başla.')->assertSee('lang="tr"', false);

    $this->get('/lang/xx')->assertRedirect();
    $this->get('/')->assertSee('Anahtarını gir, oyuna başla.');
});

test('the default language comes from the settings', function () {
    config(['app.locale' => 'tr']);
    app()->setLocale('tr');

    $this->get('/')->assertSee('Anahtarını gir, oyuna başla.');
});

test('keys can be filtered by their state', function () {
    $store = makeStore();
    $keys = [
        'unused' => makeKey($store, ['end_date' => 5]),
        'active' => makeKey($store, ['end_date' => 5, 'first_use' => now()->subDays(4)]),
        'expired' => makeKey($store, ['end_date' => 5, 'first_use' => now()->subDays(6)]),
        'disabled' => makeKey($store, ['status' => 0]),
    ];
    $forever = makeKey($store, ['first_use' => now()->subYears(5)]);

    expect(LicenseKey::withState('active')->pluck('id')->all())->toBe([$keys['active']->id, $forever->id]);

    foreach (['unused', 'expired', 'disabled'] as $state) {
        expect(LicenseKey::withState($state)->sole()->id)->toBe($keys[$state]->id);
    }
});

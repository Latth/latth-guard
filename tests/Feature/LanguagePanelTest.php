<?php

use App\Http\Controllers\LanguageController;
use App\Models\Language;
use App\Services\LanguageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/** Süper yönetici dilleri ve metinlerini panelden yönetir; ziyaretçi sonucu görür. */
beforeEach(function () {
    $this->actingAs(makeStore(['superadmin' => true]));
});

/** Metinleri panel formuyla kaydeder. */
function saveTexts(string $locale, array $texts)
{
    $fields = collect($texts)->mapWithKeys(fn ($text, $key) => [LanguageController::field($key) => $text])->all();

    return test()->put("/superadmin/languages/{$locale}", $fields);
}

/** Dil dosyası yükler. */
function loadLanguageFile(string $locale, string $content)
{
    return test()->post("/superadmin/languages/{$locale}/file", ['file' => UploadedFile::fake()->createWithContent("{$locale}.json", $content)]);
}

test('a text changed in the panel is shown on the site', function () {
    saveTexts('tr', ['Enter your key, start playing.' => 'Kodunu yaz, oyna.'])->assertSessionHas('success')->assertSessionHasNoErrors();

    $this->get('/superadmin/languages/tr?show=changed')->assertOk()->assertSee('Kodunu yaz, oyna.');
    $this->get('/lang/tr');
    $this->get('/')->assertSee('Kodunu yaz, oyna.')->assertDontSee('Anahtarını gir, oyuna başla.');

    // İngilizce de aynı şekilde değişir, diğer diller etkilenmez
    saveTexts('en', ['Enter your key, start playing.' => 'Type it, play it.']);
    $this->get('/lang/en');
    $this->get('/')->assertSee('Type it, play it.');
    $this->get('/lang/de');
    $this->get('/')->assertDontSee('Type it, play it.')->assertDontSee('Kodunu yaz, oyna.');
});

test('form errors can be changed too', function () {
    saveTexts('tr', ['validation.required' => 'Burası boş kalmaz: :attribute', 'validation.attributes.title' => 'oyun adı'])->assertSessionHasNoErrors();
    $this->get('/lang/tr');

    $this->put('/superadmin/languages/tr/name', ['language_name' => ''])->assertSessionHasErrors(['language_name' => 'Burası boş kalmaz: Menüdeki adı']);
    expect(trans('validation.attributes.title', [], 'tr'))->toBe('oyun adı')
        ->and(trans('validation.attributes.username', [], 'tr'))->toBe('Kullanıcı adı');
});

test('the language files are never written', function () {
    $before = collect(File::allFiles(lang_path()))->mapWithKeys(fn ($file) => [$file->getPathname() => md5_file($file->getPathname())])->all();

    saveTexts('tr', ['Save' => 'Sakla']);
    loadLanguageFile('de', json_encode(['Save' => 'Sichern']));
    $this->post('/superadmin/languages', ['choice' => 'nl']);
    saveTexts('nl', ['Save' => 'Opslaan']);

    expect(collect(File::allFiles(lang_path()))->mapWithKeys(fn ($file) => [$file->getPathname() => md5_file($file->getPathname())])->all())->toBe($before);
});

test('only real changes are kept and an empty text brings back the original', function () {
    saveTexts('tr', ['Save' => 'Sakla', 'Cancel' => __('Cancel', [], 'tr')]);
    expect(Language::sole()->texts)->toBe(['Save' => 'Sakla']);

    saveTexts('tr', ['Save' => '']);
    expect(Language::sole()->texts)->toBeNull()
        ->and(__('Save', [], 'tr'))->toBe('Kaydet');
});

test('a text must keep the parts that start with a colon', function (string $text) {
    saveTexts('tr', ['Delete :name?' => $text, 'Save' => 'Sakla'])->assertSessionHasErrors(LanguageController::field('Delete :name?'));

    expect(Language::count())->toBe(0);
})->with(['silinsin mi?', ':isim silinsin mi?', ':name ve :store silinsin mi?']);

test('a new language is added, translated and chosen by a visitor', function () {
    $this->post('/superadmin/languages', ['choice' => 'nl'])->assertRedirect('/superadmin/languages/nl');
    $this->get('/superadmin/languages')->assertOk()->assertSee('Nederlands');
    $this->get('/superadmin/languages/nl?show=missing')->assertOk();

    saveTexts('nl', ['Enter your key, start playing.' => 'Voer je sleutel in en speel.']);
    $this->get('/lang/nl')->assertRedirect();

    // Çevrilmemiş metinler İngilizce görünür
    $this->get('/')->assertSee('lang="nl"', false)->assertSee('Voer je sleutel in en speel.')->assertSee('The code is in the message from your seller.');
});

test('a language that is not in the list is added with its code', function () {
    $this->post('/superadmin/languages', ['choice' => 'other', 'language_code' => 'PT-br', 'language_name' => 'Português (Brasil)'])
        ->assertRedirect('/superadmin/languages/pt_BR');

    expect(Language::sole()->only(['code', 'name', 'active', 'is_default']))->toBe(['code' => 'pt_BR', 'name' => 'Português (Brasil)', 'active' => true, 'is_default' => false]);
    $this->get('/lang/pt_BR');
    $this->get('/')->assertSee('lang="pt-BR"', false);
});

test('a wrong or existing language code is refused', function (string $code) {
    $this->post('/superadmin/languages', ['choice' => 'other', 'language_code' => $code, 'language_name' => 'X'])->assertSessionHasErrors('language_code');

    expect(Language::count())->toBe(0);
})->with(['', 'tr', 'EN', 'x', 'turkish', '../tr', 'n1', 'pt_BR_x']);

test('a language that is off cannot be chosen', function () {
    $this->get('/lang/de');
    $this->put('/superadmin/languages/de/toggle')->assertSessionHas('success');

    // Önceden seçmiş olan da varsayılana döner
    $this->get('/')->assertSee('lang="en"', false)->assertDontSee('/lang/de');
    $this->get('/lang/de');
    $this->get('/')->assertSee('lang="en"', false);

    $this->put('/superadmin/languages/de/toggle');
    $this->get('/')->assertSee('/lang/de');
});

test('new visitors see the default language chosen in the panel', function () {
    $this->put('/superadmin/languages/fr/toggle');
    $this->put('/superadmin/languages/fr/default')->assertSessionHas('success');
    $this->get('/')->assertSee('lang="fr"', false);

    $this->put('/superadmin/languages/de/default');
    $this->put('/superadmin/languages/de/default');
    expect(Language::where('is_default', true)->pluck('code')->all())->toBe(['de']);

    // Ziyaretçinin kendi seçimi önce gelir
    $this->get('/lang/tr');
    $this->get('/')->assertSee('lang="tr"', false);
});

test('the default language cannot be turned off or deleted', function () {
    $this->put('/superadmin/languages/en/toggle')->assertSessionHas('error');
    $this->post('/superadmin/languages', ['choice' => 'nl']);
    $this->put('/superadmin/languages/nl/default');
    $this->put('/superadmin/languages/nl/toggle')->assertSessionHas('error');
    $this->delete('/superadmin/languages/nl')->assertSessionHas('error');

    expect(Language::sole()->only(['code', 'active', 'is_default']))->toBe(['code' => 'nl', 'active' => true, 'is_default' => true]);
});

test('deleting removes an added language and resets a shipped one', function () {
    $this->post('/superadmin/languages', ['choice' => 'nl']);
    $this->delete('/superadmin/languages/nl')->assertRedirect('/superadmin/languages');
    $this->get('/superadmin/languages/nl')->assertNotFound();

    saveTexts('tr', ['Save' => 'Sakla']);
    $this->delete('/superadmin/languages/tr')->assertSessionHas('success');
    expect(__('Save', [], 'tr'))->toBe('Kaydet');
    $this->get('/superadmin/languages/tr')->assertOk();
});

test('a language can be renamed', function () {
    $this->put('/superadmin/languages/de/name', ['language_name' => 'German'])->assertSessionHas('success');

    $this->get('/')->assertSee('German')->assertDontSee('Deutsch');
});

test('the downloaded file can be loaded back', function () {
    saveTexts('tr', ['Save' => 'Sakla']);
    $file = $this->get('/superadmin/languages/tr/file')->assertOk()->assertDownload('tr.json')->getContent();
    $texts = json_decode($file, true);

    expect($texts['Save'])->toBe('Sakla')
        ->and(array_keys($texts))->toEqualCanonicalizing(array_keys(app(LanguageService::class)->source()))
        ->and($texts)->toHaveKey('validation.required');

    $this->delete('/superadmin/languages/tr');
    loadLanguageFile('tr', $file)->assertSessionHas('success')->assertSessionMissing('error');
    expect(Language::sole()->texts)->toBe(['Save' => 'Sakla']);

    // Yeni dilin dosyasında çevrilmemiş metinlerin karşısı boştur
    $this->post('/superadmin/languages', ['choice' => 'nl']);
    $empty = json_decode($this->get('/superadmin/languages/nl/file')->getContent(), true);
    expect($empty)->toHaveCount(count($texts))->and(array_filter($empty))->toBe([]);
});

test('a loaded file changes only known and correct texts', function () {
    saveTexts('tr', ['Cancel' => 'Dur']);
    loadLanguageFile('tr', "\xEF\xBB\xBF".json_encode(['Save' => 'Sakla', 'Unknown text' => 'x', 'Delete' => ['x'], 'Delete :name?' => 'Silinsin mi?']))
        ->assertSessionHas('success')->assertSessionHas('error', fn ($error) => str_contains($error, 'Delete :name?'));

    expect(Language::sole()->texts)->toEqualCanonicalizing(['Cancel' => 'Dur', 'Save' => 'Sakla']);
});

test('a file that is not a language file is refused', function (string $content) {
    loadLanguageFile('tr', $content)->assertSessionHasErrors('file');

    expect(Language::count())->toBe(0);
})->with(['not json', '[]', '"text"', '{"Unknown text":"x"}', '<?php return [];']);

test('texts are escaped on the pages', function () {
    saveTexts('en', ['Enter your key, start playing.' => '<script>alert(1)</script>']);

    $this->get('/')->assertDontSee('<script>alert(1)</script>', false)->assertSee('<script>alert(1)</script>');
});

test('the texts can be searched in both languages', function () {
    $this->get('/superadmin/languages/tr?search=start+playing')->assertSee('Anahtarını gir, oyuna başla.')->assertDontSee('Mağaza silindi.');
    $this->get('/superadmin/languages/tr?search=oyuna+ba%C5%9Fla')->assertSee('Enter your key, start playing.');
    $this->get('/superadmin/languages/tr?search=zzzzzz')->assertOk()->assertSee('No texts found');
});

test('languages written from right to left turn the page around', function () {
    $this->get('/lang/ar');
    $this->get('/')->assertSee('lang="ar" dir="rtl"', false);

    $this->get('/lang/ru');
    $this->get('/')->assertSee('lang="ru" dir="ltr"', false);
});

test('pages open in every shipped language', function (string $locale) {
    $this->seed();
    $store = auth()->user();
    $key = makeKey($store, ['max_accounts' => 2, 'first_use' => now()], makeAccount($store));
    $this->get("/lang/{$locale}");

    foreach (['/', '/api-docs', "/{$store->slug}", '/store/dashboard', '/store/accounts', '/store/codes', "/store/codes/{$key->id}/edit", '/store/generate-codes', '/store/events', '/superadmin/dashboard', '/superadmin/stores', "/superadmin/languages/{$locale}"] as $url) {
        $this->get($url)->assertOk()->assertSee('lang="'.$locale.'"', false);
    }
})->with(fn () => array_keys((require __DIR__.'/../../config/guard.php')['locales']));

test('every shipped language has a complete form error file', function () {
    $keys = array_keys(Arr::dot(require lang_path('tr/validation.php')));

    foreach (array_diff(array_keys(config('guard.locales')), ['en']) as $locale) {
        expect(array_keys(Arr::dot(require lang_path("{$locale}/validation.php"))))->toEqualCanonicalizing($keys)
            ->and(app(LanguageService::class)->progress($locale))->toBe(100);
    }
});

test('the site opens before the languages table exists', function () {
    auth()->logout();
    Schema::drop('languages');

    $this->get('/')->assertOk()->assertSee('Enter your key, start playing.');
});

test('only the super admin reaches the languages', function () {
    $this->actingAs(makeStore());

    $this->get('/superadmin/languages')->assertRedirect();
    saveTexts('tr', ['Save' => 'x']);
    $this->post('/superadmin/languages', ['choice' => 'nl']);

    expect(Language::count())->toBe(0);
});

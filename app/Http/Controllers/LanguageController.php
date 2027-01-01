<?php

namespace App\Http\Controllers;

use App\Http\Requests\LanguageRequest;
use App\Services\LanguageService;
use App\Utils\Format;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/** Süper yönetici: diller, metinleri ve dil dosyaları */
class LanguageController extends Controller
{
    private const PER_PAGE = 40;

    public function __construct(private LanguageService $languages) {}

    public function index()
    {
        return view('pages.superadmin.languages', [
            'languages' => $this->languages->all(),
            'progress' => $this->languages->all()->map(fn ($language) => $this->languages->progress($language->code)),
            'suggestions' => $this->languages->suggestions(),
            'service' => $this->languages,
        ]);
    }

    public function store(LanguageRequest $request)
    {
        $language = $this->languages->add($request->validated('language_code'), $request->validated('language_name'));

        return redirect()->route('superadmin.languages.edit', $language->code)->with('success', __('Language added. Now translate its texts.'));
    }

    /** ?show=missing çevrilmemişleri, ?show=changed panelde değiştirilenleri listeler. */
    public function edit(Request $request, string $locale)
    {
        $language = $this->languages->findOrFail($locale);
        $source = $this->languages->source();
        $translations = $this->languages->translations($locale);
        $changes = array_intersect_key($this->languages->changes($locale), $source);
        $missing = array_diff_key($source, $translations);
        $search = trim((string) $request->query('search'));
        $show = in_array($request->query('show'), ['missing', 'changed'], true) ? $request->query('show') : 'all';

        $texts = collect(['all' => $source, 'missing' => $missing, 'changed' => array_intersect_key($source, $changes)][$show])
            ->when($search !== '', fn ($texts) => $texts->filter(fn ($english, $key) => mb_stripos($english, $search) !== false
                || mb_stripos($translations[$key] ?? '', $search) !== false));

        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('pages.superadmin.language-texts', [
            'language' => $language,
            'texts' => (new LengthAwarePaginator($texts->forPage($page, self::PER_PAGE), $texts->count(), self::PER_PAGE, $page, ['path' => $request->url()]))->withQueryString(),
            'translations' => $translations,
            'changes' => $changes,
            'counts' => ['all' => count($source), 'missing' => count($missing), 'changed' => count($changes)],
            'show' => $show,
            'search' => $search,
        ]);
    }

    /** Alan adları metnin özetidir; yalnızca formda bulunan metinler değişir. */
    public function update(Request $request, string $locale)
    {
        $language = $this->languages->findOrFail($locale);
        $texts = [];
        $errors = [];

        foreach ($this->languages->source() as $key => $english) {
            $field = self::field($key);

            if (! $request->exists($field)) {
                continue;
            }

            $text = (string) $request->input($field);

            if (mb_strlen($text) > 2000) {
                $errors[$field] = trans('validation.max.string', ['attribute' => __('Text'), 'max' => 2000]);
            } elseif (! $this->languages->keepsPlaceholders($key, $text)) {
                $parts = implode(' ', LanguageService::placeholders($english));
                $errors[$field] = $parts === '' ? __('Do not use words that start with a colon here.') : __('These parts must be in the text, unchanged: :parts', ['parts' => $parts]);
            } else {
                $texts[$key] = $text;
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $this->languages->saveTexts($language, $texts);

        return back()->with('success', __('Saved.'));
    }

    public function rename(Request $request, string $locale)
    {
        $language = $this->languages->findOrFail($locale);
        $valid = $request->validate(['language_name' => 'required|string|max:60'], attributes: ['language_name' => __('Name in the menu')]);
        $this->languages->rename($language, $valid['language_name']);

        return back()->with('success', __('Saved.'));
    }

    public function toggle(string $locale)
    {
        $language = $this->languages->findOrFail($locale);

        if ($language->active && $this->languages->isDefault($language)) {
            return back()->with('error', __('The default language cannot be turned off.'));
        }

        $this->languages->toggle($language);

        return back()->with('success', __('Saved.'));
    }

    public function makeDefault(string $locale)
    {
        $language = $this->languages->findOrFail($locale);
        $this->languages->makeDefault($language);

        return back()->with('success', __('New visitors now see :name.', ['name' => $language->name]));
    }

    /** Eklenen dili siler, hazır dilin metinlerini ilk haline döndürür. */
    public function destroy(string $locale)
    {
        $language = $this->languages->findOrFail($locale);

        if ($language->isShipped()) {
            $this->languages->delete($language);

            return back()->with('success', __('The original texts are back.'));
        }

        if ($this->languages->isDefault($language)) {
            return back()->with('error', __('The default language cannot be deleted.'));
        }

        $this->languages->delete($language);

        return redirect()->route('superadmin.languages')->with('success', __('Language deleted.'));
    }

    /** Bütün metinler tek dosyada; çevrilmemiş olanların karşısı boştur. */
    public function download(string $locale)
    {
        $language = $this->languages->findOrFail($locale);
        $texts = [...array_fill_keys(array_keys($this->languages->source()), ''), ...$this->languages->translations($locale)];

        return response()->json($texts, 200, ['Content-Disposition' => "attachment; filename=\"{$language->code}.json\""], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Yüklenen dosyadaki bilinen metinleri kaydeder; hatalı olanlar atlanır ve sayısı gösterilir. */
    public function upload(Request $request, string $locale)
    {
        $language = $this->languages->findOrFail($locale);
        $request->validate(['file' => 'required|file|max:1024'], ['file.*' => __('Choose a language file of at most 1 MB.')]);

        // Windows Not Defteri dosyanın başına görünmez bir işaret koyabilir
        $texts = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $request->file('file')->get()), true);
        $known = is_array($texts) ? array_filter(array_intersect_key($texts, $this->languages->source()), is_string(...)) : [];

        if (! $known) {
            return back()->withErrors(['file' => __('This is not a language file. Download the file of this page to see how it looks.')]);
        }

        [$good, $bad] = collect($known)->partition(fn ($text, $key) => mb_strlen($text) <= 2000 && $this->languages->keepsPlaceholders($key, $text));
        $this->languages->saveTexts($language, $good->all());

        $response = back()->with('success', trans_choice(':count text was read from the file.|:count texts were read from the file.', $good->count(), ['count' => Format::number($good->count())]));

        return $bad->isEmpty() ? $response : $response->with('error', trans_choice(
            ':count text was skipped because a part that starts with a colon is missing or different. First one: :text|:count texts were skipped because a part that starts with a colon is missing or different. First one: :text',
            $bad->count(),
            ['text' => $bad->keys()->first()],
        ));
    }

    public static function field(string $key): string
    {
        return 't-'.md5($key);
    }
}

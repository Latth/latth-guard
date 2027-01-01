<?php

namespace App\Services;

use App\Models\Language;
use App\Utils\LanguageLoader;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Diller ve metinleri. Uygulamayla gelen metinler lang/ klasöründedir; panelde yapılan değişiklikler
 * veritabanında durur ve onların üzerine yazılır. Böylece güncelleme yapılan işi silmez.
 */
class LanguageService
{
    /** Sağdan sola yazılan diller */
    private const RTL = ['ar', 'ckb', 'dv', 'fa', 'he', 'ps', 'sd', 'ug', 'ur', 'yi'];

    /** "Dil ekle" listesinde önerilenler */
    private const SUGGESTIONS = [
        'az' => 'Azərbaycanca', 'bg' => 'Български', 'bn' => 'বাংলা', 'bs' => 'Bosanski', 'cs' => 'Čeština', 'da' => 'Dansk',
        'el' => 'Ελληνικά', 'et' => 'Eesti', 'fa' => 'فارسی', 'fi' => 'Suomi', 'he' => 'עברית', 'hi' => 'हिन्दी', 'hr' => 'Hrvatski',
        'hu' => 'Magyar', 'id' => 'Bahasa Indonesia', 'ja' => '日本語', 'ka' => 'ქართული', 'kk' => 'Қазақша', 'ko' => '한국어',
        'lt' => 'Lietuvių', 'lv' => 'Latviešu', 'ms' => 'Bahasa Melayu', 'nl' => 'Nederlands', 'no' => 'Norsk', 'pl' => 'Polski',
        'ro' => 'Română', 'sk' => 'Slovenčina', 'sl' => 'Slovenščina', 'sq' => 'Shqip', 'sr' => 'Српски', 'sv' => 'Svenska',
        'th' => 'ไทย', 'uk' => 'Українська', 'ur' => 'اردو', 'uz' => 'Oʻzbekcha', 'vi' => 'Tiếng Việt', 'zh_TW' => '繁體中文',
    ];

    /** @var Collection<string, Language>|null */
    private ?Collection $languages = null;

    /** @var array<string, array<string, string>> */
    private array $texts = [];

    /** @var array<string, string>|null */
    private ?array $source = null;

    /**
     * Hazır ve panelde eklenen bütün diller, koda göre. Hiç değiştirilmemiş hazır dil kaydedilmemiş bir model olarak gelir.
     *
     * @return Collection<string, Language>
     */
    public function all(): Collection
    {
        // Veritabanı çalışmasa da hata sayfaları açılmalı
        return $this->languages ??= collect(config('guard.locales'))
            ->map(fn (string $name, string $code) => new Language(['code' => $code, 'name' => $name]))
            ->merge(rescue(fn () => Language::orderBy('name')->get(['id', 'code', 'name', 'active', 'is_default'])->keyBy('code'), [], false));
    }

    /** @return Collection<string, Language> Dil menüsündekiler */
    public function active(): Collection
    {
        return $this->all()->where('active', true);
    }

    public function findOrFail(string $code): Language
    {
        return $this->all()->get($code) ?? abort(404);
    }

    /** Panelde seçilen varsayılan dil; seçilmediyse null döner ve APP_LOCALE geçerli olur. */
    public function chosenDefault(): ?string
    {
        return $this->all()->firstWhere('is_default', true)?->code;
    }

    public function isDefault(Language $language): bool
    {
        return $language->code === ($this->chosenDefault() ?? config('guard.default_locale'));
    }

    /** @return array<string, string> Henüz eklenmemiş yaygın diller */
    public function suggestions(): array
    {
        return array_diff_key(self::SUGGESTIONS, $this->all()->all());
    }

    public static function direction(string $code): string
    {
        return in_array(strtolower(Str::before(str_replace('-', '_', $code), '_')), self::RTL, true) ? 'rtl' : 'ltr';
    }

    /**
     * Çevrilebilir bütün metinler ve İngilizceleri. Form hataları "validation.required" gibi bir anahtar taşır.
     *
     * @return array<string, string>
     */
    public function source(): array
    {
        if ($this->source !== null) {
            return $this->source;
        }

        $texts = array_keys($this->jsonFile('tr'));
        $english = Arr::dot($this->loader()->shipped('en', 'validation'));
        $source = array_combine($texts, $texts);

        foreach (array_keys($this->validationFile('tr')) as $key) {
            $source['validation.'.$key] = $english[$key] ?? str_replace('_', ' ', Str::after($key, 'attributes.'));
        }

        return $this->source = $source;
    }

    /** @return array<string, string> Uygulamayla gelen çeviriler; panelde eklenen dil için boş */
    public function shipped(string $code): array
    {
        if ($code === 'en') {
            return $this->source();
        }

        return [...$this->jsonFile($code), ...Arr::prependKeysWith($this->validationFile($code), 'validation.')];
    }

    /** @return array<string, string> Yalnızca panelde değiştirilen metinler */
    public function changes(string $code): array
    {
        return $this->texts[$code] ??= rescue(fn () => Language::firstWhere('code', $code)?->texts, [], false) ?? [];
    }

    /** @return array<string, string> Sayfalarda görünen çeviriler; çevrilmemiş metinler burada yoktur */
    public function translations(string $code): array
    {
        return array_intersect_key([...$this->shipped($code), ...$this->changes($code)], $this->source());
    }

    /** Çevrilmiş metinlerin yüzdesi. Eksik varken 100 göstermez. */
    public function progress(string $code): int
    {
        return (int) floor(count($this->translations($code)) / count($this->source()) * 100);
    }

    /**
     * Metinleri kaydeder. Boş bırakılan ya da ilk haliyle aynı olan metin için değişiklik tutulmaz.
     *
     * @param  array<string, ?string>  $texts
     */
    public function saveTexts(Language $language, array $texts): void
    {
        $shipped = $this->shipped($language->code);

        $this->change($language, function (Language $language) use ($texts, $shipped) {
            $changes = $language->texts ?? [];

            foreach (array_intersect_key($texts, $this->source()) as $key => $text) {
                $text = self::clean($text);

                if ($text === '' || $text === ($shipped[$key] ?? null)) {
                    unset($changes[$key]);
                } else {
                    $changes[$key] = $text;
                }
            }

            $language->texts = $changes ?: null;
        });
    }

    /** Metindeki :isim gibi parçalar İngilizcesiyle aynı olmalı, yoksa sayfada boşluk ya da ham metin görünür. */
    public function keepsPlaceholders(string $key, ?string $text): bool
    {
        return self::clean($text) === '' || self::placeholders($text) === self::placeholders($this->source()[$key]);
    }

    /** @return list<string> */
    public static function placeholders(string $text): array
    {
        preg_match_all('/:[a-z_]+/i', $text, $matches);

        return collect($matches[0])->map(strtolower(...))->unique()->sort()->values()->all();
    }

    public function add(string $code, string $name): Language
    {
        $language = Language::create(['code' => $code, 'name' => $name]);
        $this->forget();

        return $language;
    }

    public function rename(Language $language, string $name): void
    {
        $this->change($language, fn (Language $language) => $language->name = $name);
    }

    public function toggle(Language $language): Language
    {
        return $this->change($language, fn (Language $language) => $language->active = ! $language->active);
    }

    /** Yeni ziyaretçilerin gördüğü dil; menüde de açık olur. */
    public function makeDefault(Language $language): void
    {
        $this->change($language, function (Language $language) {
            Language::where('code', '!=', $language->code)->update(['is_default' => false]);
            $language->fill(['is_default' => true, 'active' => true]);
        });
    }

    /** Eklenen dil silinir; hazır dilin yalnızca metinleri ilk haline döner. */
    public function delete(Language $language): void
    {
        if ($language->isShipped()) {
            $this->change($language, fn (Language $language) => $language->texts = null);
        } else {
            Language::where('code', $language->code)->delete();
            $this->forget();
        }
    }

    /** Kaydı kilitleyip değiştirir; aynı anda gelen iki kayıt birbirinin metnini silmez. */
    private function change(Language $language, callable $callback): Language
    {
        $saved = DB::transaction(function () use ($language, $callback) {
            $record = Language::where('code', $language->code)->lockForUpdate()->first()
                ?? new Language($language->only(['code', 'name', 'active', 'is_default']));
            $callback($record);
            $record->save();

            return $record;
        });
        $this->forget();

        return $saved;
    }

    private function forget(): void
    {
        $this->languages = null;
        $this->texts = [];
        app('translator')->setLoaded([]);
    }

    private static function clean(?string $text): string
    {
        return trim(str_replace("\r\n", "\n", (string) $text));
    }

    private function loader(): LanguageLoader
    {
        return app('translation.loader');
    }

    private function jsonFile(string $code): array
    {
        return $this->loader()->shipped($code, '*', '*');
    }

    private function validationFile(string $code): array
    {
        $file = lang_path($code.'/validation.php');

        return preg_match('/^\w+$/', $code) && is_file($file) ? Arr::dot(require $file) : [];
    }
}

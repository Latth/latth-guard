<?php

namespace App\Utils;

use App\Services\LanguageService;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Translation\FileLoader;

/** lang/ klasöründeki metinleri okur ve panelde değiştirilenleri üzerine yazar. */
class LanguageLoader extends FileLoader
{
    public function load($locale, $group, $namespace = null)
    {
        $lines = $this->shipped($locale, $group, $namespace);

        // Paketlerin kendi metinleri ("paket::dosya.metin") panelde düzenlenmez
        if ($namespace !== null && $namespace !== '*') {
            return $lines;
        }

        foreach (app(LanguageService::class)->changes($locale) as $key => $text) {
            if ($group === '*' && ! str_starts_with($key, 'validation.')) {
                $lines[$key] = $text;
            } elseif ($group !== '*' && str_starts_with($key, $group.'.')) {
                Arr::set($lines, Str::after($key, $group.'.'), $text);
            }
        }

        return $lines;
    }

    /** Panel değişiklikleri olmadan, dosyalardaki hali */
    public function shipped(string $locale, string $group, ?string $namespace = null): array
    {
        return parent::load($locale, $group, $namespace);
    }
}

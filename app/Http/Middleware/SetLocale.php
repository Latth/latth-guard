<?php

namespace App\Http\Middleware;

use App\Services\LanguageService;
use Closure;
use Illuminate\Http\Request;

/** Ziyaretçinin seçtiği dil; seçim yoksa panelde seçilen varsayılan, o da yoksa APP_LOCALE geçerlidir. */
class SetLocale
{
    public function __construct(private LanguageService $languages) {}

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale');

        // Seçtiği dil sonradan kapatılmış olabilir
        if (! $locale || ! $this->languages->active()->has($locale)) {
            $locale = $this->languages->chosenDefault();
        }

        if ($locale) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}

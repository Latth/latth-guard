<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Ziyaretçinin seçtiği dil; seçim yoksa APP_LOCALE geçerlidir. */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = $request->session()->get('locale');

        if (array_key_exists($locale, config('guard.locales'))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}

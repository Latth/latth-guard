<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/** Tarayıcıya sayfanın ne yükleyebileceğini ve nerede gösterilebileceğini söyler. Hata sayfalarında da çalışır. */
class SecurityHeaders
{
    // Alpine ifadeleri 'unsafe-eval' ister; satır içi script yine çalışmaz. Kapaklar başka sitelerden gelebilir.
    private const POLICY = "default-src 'self'; script-src 'self' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; "
        ."img-src 'self' data: blob: https: http:; media-src 'self' https: http:; object-src 'none'; "
        ."base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ]);
        header_remove('X-Powered-By');

        // Geliştirmede Vite ve hata sayfası satır içi script kullanır
        if (! config('app.debug') && ! Vite::isRunningHot()) {
            $response->headers->set('Content-Security-Policy', self::POLICY);
        }

        // Hesap bilgisi gösterebilen sayfalar, çıkıştan sonra "geri" ile açılamaz
        if (session()->hasAny(['customer_code_info', auth()->guard('web')->getName(), auth()->guard('customer')->getName()])) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}

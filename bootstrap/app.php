<?php

use App\Exceptions\KeyException;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CustomerAuthenticate;
use App\Http\Middleware\CustomerGuestRedirect;
use App\Http\Middleware\DetectStoreDomain;
use App\Http\Middleware\RedirectIfAuth;
use App\Http\Middleware\RejectArrayInput;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SuperAdminAuthenticate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(SecurityHeaders::class);

        // Adresi rota eşleşmesinden önce değiştirir
        $middleware->append(DetectStoreDomain::class);

        $middleware->web(append: [
            SetLocale::class,
            RejectArrayInput::class,
        ]);

        $middleware->alias([
            'admin.auth' => Authenticate::class,
            'guest.auth' => RedirectIfAuth::class,
            'superadmin.auth' => SuperAdminAuthenticate::class,
            'customer.auth' => CustomerAuthenticate::class,
            'customer.guest' => CustomerGuestRedirect::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API istemcisi Accept başlığı göndermese de hatalar JSON döner
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Form hatasında hesap şifreleri oturuma yazılmaz
        $exceptions->dontFlash(['steam_password', 'totp_secret', 'linked_steam_password', 'linked_password', 'linked_totp_secret']);

        // Anahtar kuralları hata değildir; loglanmaz, kullanıcıya gösterilir
        $exceptions->dontReport(KeyException::class);

        // Doğrulamadan geçip aynı anda kaydedilen ikinci kayıt (kullanıcı adı, e-posta) veritabanında durur
        $exceptions->render(fn (UniqueConstraintViolationException $e, Request $request) => $request->is('api/*')
            ? null
            : back()->withInput()->with('error', __('This record already exists.')));

        $exceptions->render(function (KeyException $e, Request $request) {
            $isApi = $request->is('api/*');

            if (! $isApi && ! $request->expectsJson()) {
                return back()->withInput()->with('error', $e->translated());
            }

            $seconds = $e->params['seconds'] ?? null;

            return response()->json(array_filter([
                'error' => $e->translated($isApi ? 'en' : null),
                'remaining_seconds' => $seconds,
            ]), $e->status, $seconds ? ['Retry-After' => $seconds] : []);
        });
    })->create();

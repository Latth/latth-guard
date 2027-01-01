<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Authenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('store.login');
        }

        // Süper yönetici erişimi kapattıysa açık oturumlar da hemen sonlanır
        if (! Auth::user()->canUsePanel()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('store.login')
                ->withErrors(['admin_email' => __('Access to this store has been turned off. Please contact the administrator.')]);
        }

        return $next($request);
    }
}

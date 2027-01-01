<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SuperAdminAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check() || ! Auth::user()->superadmin) {
            return redirect()->route('store.dashboard')->with('error', __('You cannot open this page.'));
        }

        return $next($request);
    }
}

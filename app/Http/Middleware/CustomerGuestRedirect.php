<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerGuestRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth('customer')->check()) {
            return redirect()->route('customer.my-games');
        }

        return $next($request);
    }
}

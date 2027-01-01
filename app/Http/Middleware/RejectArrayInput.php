<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hiçbir form liste göndermez; "?search[]=x" gibi istekler sayfa koduna ulaşmadan reddedilir. */
class RejectArrayInput
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(collect($request->input())->contains(fn ($value) => is_array($value)), 400);

        return $next($request);
    }
}

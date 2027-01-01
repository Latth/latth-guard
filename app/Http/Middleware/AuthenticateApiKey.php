<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** "Authorization: Bearer lg_live_..." başlığını doğrular; anahtar $request->attributes->get('apiKey') ile alınır. */
class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->reject('An API key is required. Send it as "Authorization: Bearer <key>".');
        }

        $apiKey = ApiKey::findByPlainKey($token);

        if (! $apiKey) {
            return $this->reject('Invalid API key.');
        }

        if (! $apiKey->status) {
            return $this->reject('This API key is disabled.');
        }

        if (! $apiKey->allowsOrigin($request->headers->get('Origin') ?? $request->headers->get('Referer'))) {
            return $this->reject('This API key cannot be used from this domain.', 403);
        }

        // Her istekte yazmamak için dakikada bir güncellenir
        if (! $apiKey->last_used_at?->isAfter(now()->subMinute())) {
            $apiKey->update(['last_used_at' => now()]);
        }

        $request->attributes->set('apiKey', $apiKey);

        return $next($request);
    }

    private function reject(string $message, int $status = 401): Response
    {
        return response()->json(['error' => $message], $status);
    }
}

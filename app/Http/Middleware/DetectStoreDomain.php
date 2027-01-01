<?php

namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * {slug}.<ana alan adı> ve mağazaya atanmış özel alan adlarında / ve /games
 * adreslerini mağazanın sayfalarına çevirir. Rota eşleşmesinden önce çalışmalı:
 * bootstrap/app.php içinde genel middleware'dir.
 */
class DetectStoreDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();

        if (! in_array($path, ['/', '/games'], true) || ! $slug = $this->storeSlug($request->getHost())) {
            return $next($request);
        }

        $query = $request->getQueryString();

        // Yol, istek nesnesinde önbelleklendiği için yeni nesne gerekir
        return $next($request->duplicate(server: [
            ...$request->server->all(),
            'REQUEST_URI' => '/'.$slug.rtrim($path, '/').($query ? '?'.$query : ''),
        ]));
    }

    private function storeSlug(string $host): ?string
    {
        $mainDomain = config('guard.main_domain');

        if ($host === $mainDomain) {
            return null;
        }

        $subdomain = str_ends_with($host, '.'.$mainDomain) ? substr($host, 0, -strlen('.'.$mainDomain)) : null;

        return Store::where('custom_domain', $host)
            ->when($subdomain, fn ($query) => $query->orWhere('slug', $subdomain))
            ->value('slug');
    }
}

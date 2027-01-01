<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Apply baseline defensive HTTP security headers to every response.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()', false);
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups', false);
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none', false);
        $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy($request), false);
        $response->headers->remove('X-Powered-By');

        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        return $response;
    }

    /**
     * Build a restrictive, compatibility-safe Content-Security-Policy header.
     */
    protected function buildContentSecurityPolicy(Request $request): string
    {
        if ($request->routeIs('cms.logs')) {
            $directives = [
                "default-src 'self'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
                "object-src 'none'",
                "script-src 'self' 'unsafe-inline' https://code.jquery.com https://maxcdn.bootstrapcdn.com https://cdn.datatables.net https://use.fontawesome.com",
                "style-src 'self' 'unsafe-inline' https://maxcdn.bootstrapcdn.com https://cdn.datatables.net",
                "font-src 'self' data: https://maxcdn.bootstrapcdn.com https://use.fontawesome.com",
                "img-src 'self' data: https:",
                "connect-src 'self'",
            ];

            if ($request->isSecure() && app()->isProduction()) {
                $directives[] = 'upgrade-insecure-requests';
            }

            return implode('; ', $directives);
        }

        $viteOrigins = $this->resolveViteHotOrigins();
        $viteHttp = $viteOrigins['http'];
        $viteWs = $viteOrigins['ws'];

        $scriptSrc = trim("'self' 'unsafe-inline' https://challenges.cloudflare.com {$viteHttp}");
        $styleSrc = trim("'self' 'unsafe-inline' https://fonts.bunny.net {$viteHttp}");
        $imgSrc = trim("'self' data: blob: https: {$viteHttp}");
        $connectSrc = trim("'self' https://challenges.cloudflare.com {$viteHttp} {$viteWs}");

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self' https://accounts.google.com",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "font-src 'self' data: https://fonts.bunny.net",
            "img-src {$imgSrc}",
            "frame-src 'self' https://challenges.cloudflare.com",
            "child-src 'self' https://challenges.cloudflare.com",
            "worker-src 'self' blob: https://challenges.cloudflare.com",
            "connect-src {$connectSrc}",
        ];

        if ($request->isSecure() && app()->isProduction()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /**
     * Allow local Vite dev server origins only when Vite HMR hot file is active outside production.
     *
     * @return array{http: string, ws: string}
     */
    protected function resolveViteHotOrigins(): array
    {
        if (app()->isProduction()) {
            return ['http' => '', 'ws' => ''];
        }

        $hotPath = public_path('hot');
        if (! is_file($hotPath)) {
            return ['http' => '', 'ws' => ''];
        }

        $hotUrl = trim((string) @file_get_contents($hotPath));
        $parsed = parse_url($hotUrl);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return ['http' => '', 'ws' => ''];
        }

        $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
        $httpOrigin = $parsed['scheme'].'://'.$parsed['host'].$port;
        $wsScheme = $parsed['scheme'] === 'https' ? 'wss' : 'ws';
        $wsOrigin = $wsScheme.'://'.$parsed['host'].$port;

        return [
            'http' => $httpOrigin,
            'ws' => $wsOrigin,
        ];
    }
}

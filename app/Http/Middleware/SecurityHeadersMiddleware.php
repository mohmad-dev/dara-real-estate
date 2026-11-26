<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-XSS-Protection', '0');

        if ($request->isSecure() || app()->environment('production')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (config('brokerage.csp_enabled', true)) {
            $response->headers->set('Content-Security-Policy', $this->buildCsp());
        }

        return $response;
    }

    private function buildCsp(): string
    {
        $isLocal = app()->isLocal();
        $viteHttp = $isLocal ? ' http://localhost:5175 http://127.0.0.1:5175' : '';
        $viteWs = $isLocal ? ' ws://localhost:5175 ws://127.0.0.1:5175' : '';

        $analyticsOrigin = '';
        $analyticsUrl = config('brokerage.analytics_script_url');
        if (is_string($analyticsUrl) && $analyticsUrl !== '') {
            $parsed = parse_url($analyticsUrl);
            if (is_array($parsed) && isset($parsed['scheme'], $parsed['host'])) {
                $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
                $analyticsOrigin = ' '.$parsed['scheme'].'://'.$parsed['host'].$port;
            }
        }

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "object-src 'none'",
            "img-src 'self' data: blob:",
            "font-src 'self' data: https://fonts.gstatic.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$viteHttp}",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$viteHttp}{$analyticsOrigin}",
            "connect-src 'self'{$viteHttp}{$viteWs}{$analyticsOrigin}",
        ];

        return implode('; ', $directives);
    }
}

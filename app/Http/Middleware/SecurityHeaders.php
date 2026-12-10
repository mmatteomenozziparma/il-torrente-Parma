<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header di sicurezza HTTP per tutte le risposte.
 *
 * Il sito pubblico non usa script o stili inline, quindi la CSP è stretta.
 * Il pannello /admin (Filament/Livewire) ha bisogno di 'unsafe-inline' e 'unsafe-eval':
 * per questo riceve una CSP separata, e resta comunque accessibile solo alla redazione.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $imgHosts = implode(' ', config('torrente.extra_img_hosts', []));
        $isAdmin = $request->is('admin', 'admin/*', 'livewire*', 'filament/*');

        $csp = $isAdmin
            ? "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' data: https://fonts.bunny.net; img-src 'self' data: blob: https: ; connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'"
            : "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: {$imgHosts}; media-src 'self'; font-src 'self'; connect-src 'self'; frame-src https://www.youtube-nocookie.com; frame-ancestors 'none'; form-action 'self' https://accounts.google.com https://github.com https://appleid.apple.com https://login.microsoftonline.com https://disqus.com; base-uri 'self'; object-src 'none'".($request->isSecure() && app()->isProduction() ? '; upgrade-insecure-requests' : '');

        $headers = [
            'Content-Security-Policy' => $csp,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        if ($request->isSecure() && app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=63072000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}

<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [SetLocale::class]);
        // Dietro un reverse proxy / load balancer (Docker, Forge, Cloudflare...):
        // impostare TRUSTED_PROXIES nel .env con gli IP del proxy, mai "*" se esposto direttamente.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Sign in with Apple torna con un POST cross-site: niente token CSRF possibile,
        // la verifica è fatta dal nonce cifrato nel cookie (vedi SocialLoginController).
        $middleware->validateCsrfTokens(except: ['auth/apple/callback']);
        $middleware->encryptCookies(except: ['socialite_apple_nonce']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'jsonapi/*') || $request->expectsJson(),
        );
    })->create();

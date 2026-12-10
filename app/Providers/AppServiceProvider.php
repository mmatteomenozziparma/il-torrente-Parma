<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // In sviluppo segnala subito lazy loading e attributi non esistenti.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Forza https solo se il sito è davvero servito in https (una sandbox FTP può essere solo http).
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('partials.pagination');

        RateLimiter::for('comments', function (Request $request) {
            return [
                Limit::perMinute(3)->by('c:'.($request->user()?->id ?: $request->ip())),
                Limit::perDay(50)->by('cd:'.($request->user()?->id ?: $request->ip())),
            ];
        });
    }
}

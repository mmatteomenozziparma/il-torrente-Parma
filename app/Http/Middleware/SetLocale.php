<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Applica la lingua dell'interfaccia scelta dal lettore (salvata in sessione). */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locales = array_keys(config('torrente.locales'));
        $locale = $request->session()->get('locale');

        if (! in_array($locale, $locales, true)) {
            $locale = $request->getPreferredLanguage($locales) ?: config('app.locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}

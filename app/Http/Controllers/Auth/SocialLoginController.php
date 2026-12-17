<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * Accesso dei lettori con Google, GitHub, Apple, Microsoft o Disqus.
 * L'accesso con email e password è in EmailAuthController; la redazione entra da /admin.
 */
class SocialLoginController extends Controller
{
    public function show(Request $request): View
    {
        if ($request->filled('torna') && str_starts_with((string) $request->query('torna'), '/') && ! str_starts_with((string) $request->query('torna'), '//')) {
            $request->session()->put('url.intended', url((string) $request->query('torna')));
        }

        return view('auth.login', [
            'providers' => self::enabledProviders(),
            'emailLogin' => (bool) config('torrente.email_login'),
            'mode' => $request->routeIs('register') ? 'register' : 'login',
        ]);
    }

    public function redirect(string $provider): RedirectResponse
    {
        abort_unless(array_key_exists($provider, self::enabledProviders()), 404);

        return $this->driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        abort_unless(array_key_exists($provider, self::enabledProviders()), 404);

        try {
            $remote = $this->driver($provider)->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['social' => __('Accesso non riuscito. Riprova.')]);
        }

        $email = mb_strtolower(trim((string) $remote->getEmail()));
        if ($email === '') {
            return redirect()->route('login')->withErrors(['social' => __('Il tuo account non ha un indirizzo email verificato.')]);
        }

        $user = User::where('provider', $provider)->where('provider_id', (string) $remote->getId())->first();

        if (! $user) {
            // Non colleghiamo automaticamente account esistenti con la stessa email:
            // eviterebbe furti di account tramite provider con email non verificate.
            if (User::where('email', $email)->exists()) {
                return redirect()->route('login')->withErrors(['social' => __('Esiste già un account con questa email. Accedi con il metodo usato la prima volta.')]);
            }
            $user = User::create([
                'name' => mb_substr($remote->getName() ?: $remote->getNickname() ?: 'Lettore', 0, 80),
                'email' => $email,
                'provider' => $provider,
                'provider_id' => (string) $remote->getId(),
                'avatar_url' => $remote->getAvatar(),
                'preferred_langcode' => app()->getLocale(),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if ($user->blocked) {
            return redirect()->route('login')->withErrors(['social' => __('Questo account è stato sospeso.')]);
        }

        Auth::login($user, remember: false);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Driver Socialite con le impostazioni particolari di alcuni provider. */
    private function driver(string $provider): Provider
    {
        $driver = Socialite::driver($provider);

        return match ($provider) {
            // Apple risponde con un POST cross-site: niente sessione, la protezione CSRF
            // è un nonce cifrato in un cookie legato al browser che ha avviato l'accesso.
            'apple' => $driver->stateless()->cookieNonce()->scopes(['name', 'email']),
            // Disqus restituisce l'email solo con lo scope "email".
            'disqus' => $driver->scopes(['read', 'email']),
            default => $driver,
        };
    }

    /** @return array<string,string> */
    public static function enabledProviders(): array
    {
        return array_filter(
            config('torrente.social_providers'),
            fn ($label, $key) => filled(config("services.$key.client_id")) && (
                filled(config("services.$key.client_secret"))
                // Apple: in alternativa al secret basta la chiave .p8 con Team ID e Key ID.
                || ($key === 'apple' && filled(config('services.apple.private_key')) && filled(config('services.apple.team_id')) && filled(config('services.apple.key_id')))
            ),
            ARRAY_FILTER_USE_BOTH,
        );
    }
}

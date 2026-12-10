<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Registrazione e accesso dei lettori con email e password, recupero password
 * e conferma dell'indirizzo email. Le password sono salvate solo come hash (bcrypt).
 */
class EmailAuthController extends Controller
{
    public function __construct()
    {
        abort_unless(config('torrente.email_login'), 404);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ]);

        // Messaggio unico per email inesistente o password errata: non rivela quali account esistono.
        if (! Auth::attempt(['email' => mb_strtolower($data['email']), 'password' => $data['password']], $request->boolean('ricordami'))) {
            throw ValidationException::withMessages(['email' => __('Email o password non corretti.')]);
        }

        if ($request->user()->blocked) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => __('Questo account è stato sospeso.')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'string', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:200', PasswordRule::min(10)->letters()->numbers()],
            'privacy' => ['accepted'],
            // Campo trappola per i bot.
            'website' => ['prohibited'],
        ]);

        $user = User::create([
            'name' => strip_tags($data['name']),
            'email' => $data['email'],
            'password' => $data['password'],
            'provider' => 'email',
            'preferred_langcode' => app()->getLocale(),
        ]);

        // Invia l'email di conferma (listener standard di Laravel).
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', config('torrente.require_verified_email')
            ? __('Account creato. Ti abbiamo inviato un’email: conferma l’indirizzo per poter commentare.')
            : __('Account creato. Benvenuto!'));
    }

    public function forgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email', 'max:190']]);
        Password::sendResetLink(['email' => mb_strtolower((string) $request->input('email'))]);

        // Stessa risposta in ogni caso, per non rivelare quali email sono registrate.
        return back()->with('status', __('Se l’indirizzo è registrato, riceverai a breve un’email con il link per reimpostare la password.'));
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'password' => ['required', 'confirmed', 'max:200', PasswordRule::min(10)->letters()->numbers()],
        ]);

        $status = Password::reset(
            ['email' => mb_strtolower((string) $request->input('email'))] + $request->only('password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('Il link non è valido o è scaduto. Richiedine uno nuovo.')]);
        }

        return redirect()->route('login')->with('status', __('Password aggiornata. Ora puoi accedere.'));
    }

    public function verifyNotice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('home')
            : view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('home')->with('status', __('Email confermata. Ora puoi commentare.'));
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('status', __('Ti abbiamo inviato un nuovo link di conferma.'));
    }
}

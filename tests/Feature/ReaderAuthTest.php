<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\SocialLoginController;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ReaderAuthTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Lucia Bianchi',
            'email' => 'Lucia@Example.com',
            'password' => 'fiume-Parma-2026',
            'password_confirmation' => 'fiume-Parma-2026',
            'privacy' => '1',
        ];
    }

    public function test_reader_can_register_with_email_and_must_confirm_it_before_commenting(): void
    {
        Notification::fake();
        $this->seed(ContentSeeder::class);

        $this->post('/registrati', $this->registration())->assertRedirect(route('home'));

        $user = User::where('email', 'lucia@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('reader', $user->fresh()->role);
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame('fiume-Parma-2026', $user->password);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->post('/articolo/il-bianco-e-il-nero/commenti', ['body' => 'Primo commento'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(0, $user->comments()->count());

        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($link)->assertRedirect(route('home'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->post('/articolo/il-bianco-e-il-nero/commenti', ['body' => 'Primo commento'])->assertRedirect();
        $this->assertSame(1, $user->comments()->count());
    }

    public function test_registration_rejects_weak_passwords_bots_and_missing_consent(): void
    {
        $this->post('/registrati', $this->registration(['password' => 'corta', 'password_confirmation' => 'corta']))->assertSessionHasErrors('password');
        $this->post('/registrati', $this->registration(['privacy' => null]))->assertSessionHasErrors('privacy');
        $this->post('/registrati', $this->registration(['website' => 'http://spam.example']))->assertSessionHasErrors('website');
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_role_cannot_be_injected_at_registration(): void
    {
        Notification::fake();
        $this->post('/registrati', $this->registration(['role' => 'admin', 'blocked' => false]));
        $this->assertSame('reader', User::firstOrFail()->fresh()->role);
    }

    public function test_reader_can_log_in_and_errors_do_not_reveal_accounts(): void
    {
        $user = User::factory()->create(['email' => 'mario@example.com', 'password' => 'fiume-Parma-2026']);

        $this->post('/accedi', ['email' => 'mario@example.com', 'password' => 'sbagliata-123'])
            ->assertSessionHasErrors(['email' => 'Email o password non corretti.']);
        $this->post('/accedi', ['email' => 'nessuno@example.com', 'password' => 'sbagliata-123'])
            ->assertSessionHasErrors(['email' => 'Email o password non corretti.']);
        $this->assertGuest();

        $this->post('/accedi', ['email' => 'MARIO@example.com', 'password' => 'fiume-Parma-2026'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_blocked_and_social_only_accounts_cannot_log_in_with_password(): void
    {
        $blocked = User::factory()->create(['email' => 'b@example.com', 'password' => 'fiume-Parma-2026']);
        $blocked->forceFill(['blocked' => true])->save();
        $this->post('/accedi', ['email' => 'b@example.com', 'password' => 'fiume-Parma-2026'])->assertSessionHasErrors('email');
        $this->assertGuest();

        User::factory()->create(['email' => 's@example.com', 'password' => null, 'provider' => 'google', 'provider_id' => '1']);
        $this->post('/accedi', ['email' => 's@example.com', 'password' => ''])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_password_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'mario@example.com']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/accedi', ['email' => 'mario@example.com', 'password' => 'tentativo-'.$i]);
        }
        $this->post('/accedi', ['email' => 'mario@example.com', 'password' => 'altro'])->assertStatus(429);
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mario@example.com']);

        $this->post('/password/dimenticata', ['email' => 'nessuno@example.com'])->assertSessionHas('status');
        $this->post('/password/dimenticata', ['email' => 'mario@example.com'])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use (&$token) {
            $token = $n->token;

            return true;
        });
        $this->get('/password/reimposta/'.$token.'?email=mario@example.com')->assertOk()->assertSee('Nuova password');

        $this->post('/password/reimposta', [
            'token' => $token, 'email' => 'mario@example.com',
            'password' => 'nuova-Password-99', 'password_confirmation' => 'nuova-Password-99',
        ])->assertRedirect(route('login'));

        $this->post('/accedi', ['email' => 'mario@example.com', 'password' => 'nuova-Password-99'])->assertRedirect(route('home'));
    }

    public function test_extra_social_providers_appear_only_when_configured(): void
    {
        config([
            'services.microsoft.client_id' => 'id', 'services.microsoft.client_secret' => 'secret',
            'services.disqus.client_id' => 'id', 'services.disqus.client_secret' => 'secret',
            'services.apple.client_id' => 'it.iltorrente.web', 'services.apple.team_id' => 'TEAM', 'services.apple.key_id' => 'KEY',
            'services.apple.private_key' => base_path('storage/app/private/apple.p8'),
        ]);

        $this->assertSame(['apple', 'microsoft', 'disqus'], array_keys(SocialLoginController::enabledProviders()));
        $this->get('/accedi')->assertOk()
            ->assertSee('Continua con Apple')->assertSee('Continua con Microsoft')->assertSee('Continua con Disqus')
            ->assertDontSee('Continua con Google');

        $ms = $this->get('/auth/microsoft/redirect')->assertRedirect();
        $this->assertStringStartsWith('https://login.microsoftonline.com/common/oauth2/v2.0/authorize', $ms->headers->get('Location'));

        $dq = $this->get('/auth/disqus/redirect')->assertRedirect();
        $this->assertStringContainsString('disqus.com', $dq->headers->get('Location'));
        $this->assertStringContainsString('email', urldecode($dq->headers->get('Location')));

        $apple = $this->get('/auth/apple/redirect')->assertRedirect();
        $this->assertStringStartsWith('https://appleid.apple.com/auth/authorize', $apple->headers->get('Location'));
        $this->assertStringContainsString('response_mode=form_post', $apple->headers->get('Location'));
        $apple->assertCookie('socialite_apple_nonce', null, false);

        // Il POST di ritorno da Apple non viene bloccato dal CSRF (419): fallisce solo la verifica del nonce.
        $this->post('/auth/apple/callback', ['code' => 'x', 'state' => 'y'])->assertRedirect(route('login'));
    }
}

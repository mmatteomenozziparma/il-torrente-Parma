<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'torrente:create-admin {email} {--name=Amministratore} {--role=admin : admin oppure editor}';

    protected $description = 'Crea (o promuove) un utente della redazione con accesso a /admin';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $role = (string) $this->option('role');
        if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_EDITOR], true)) {
            $this->error('Ruolo non valido: usa admin o editor.');

            return self::FAILURE;
        }

        // In automatico (script di build) la password arriva da una variabile d'ambiente, mai da argomento.
        $password = (string) (getenv('TORRENTE_ADMIN_PASSWORD') ?: $this->secret('Password (min. 12 caratteri, lettere maiuscole/minuscole, numeri e simboli)'));
        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email'],
            'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->name ?: (string) $this->option('name');
        $user->password = $password;
        $user->forceFill(['role' => $role, 'blocked' => false, 'email_verified_at' => now()])->save();

        $this->info("Utente {$email} pronto con ruolo {$role}. Al primo accesso a /admin verrà chiesto di configurare la verifica in due passaggi.");

        return self::SUCCESS;
    }
}

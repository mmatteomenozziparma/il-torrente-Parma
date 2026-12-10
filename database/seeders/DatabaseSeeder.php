<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Nessun utente con password di default: l'amministratore si crea con
     * `php artisan torrente:create-admin`.
     */
    public function run(): void
    {
        $this->call(ContentSeeder::class);
    }
}

#!/usr/bin/env bash
# Deploy su un server classico (VPS, Forge, Ploi...). Da lanciare nella cartella del sito.
set -euo pipefail

if [ ! -f .env ]; then echo "Manca il file .env (copia .env.example e compila i segreti)"; exit 1; fi
grep -q '^APP_ENV=production' .env || { echo "APP_ENV deve essere production"; exit 1; }
grep -q '^APP_DEBUG=false' .env || { echo "APP_DEBUG deve essere false"; exit 1; }

php artisan down --retry=60 || true
git pull --ff-only
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
composer audit --locked --no-interaction || echo "ATTENZIONE: vulnerabilità note nelle dipendenze, controlla l'output sopra"
php artisan migrate --force
php artisan storage:link || true
php artisan filament:assets
php artisan optimize
php artisan queue:restart
php artisan up
echo "Deploy completato."

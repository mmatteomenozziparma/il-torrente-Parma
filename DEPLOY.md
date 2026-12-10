# Deploy

Due strade, entrambe con HTTPS obbligatorio davanti al sito.

## A. Docker (consigliata)

1. Sul server crea `.env.production` (mai nel repository) partendo da `.env.example` e imposta almeno:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://iltorrente.example
   APP_KEY=base64:...            # php artisan key:generate --show
   DB_CONNECTION=mariadb
   DB_HOST=db
   DB_DATABASE=il_torrente
   DB_USERNAME=il_torrente
   DB_PASSWORD=una-password-lunga-e-casuale
   SESSION_SECURE_COOKIE=true
   TRUSTED_PROXIES=172.16.0.0/12  # IP del reverse proxy
   GOOGLE_CLIENT_ID=... / GOOGLE_CLIENT_SECRET=...
   GITHUB_CLIENT_ID=... / GITHUB_CLIENT_SECRET=...
   ```
2. `DB_PASSWORD=... docker compose up -d --build`
3. Il container ascolta solo su `127.0.0.1:8080`: pubblicalo con un reverse proxy con certificato (Caddy, Traefik, Nginx + Let's Encrypt).
4. Prima volta: `docker compose exec app php artisan db:seed --force` (importa i contenuti) e `docker compose exec app php artisan torrente:create-admin tu@esempio.it`.

L'avvio si blocca da solo se manca `APP_KEY` o se `APP_DEBUG=true` in produzione. Il container gira PHP come `www-data`, non espone `.env`, `.git` o file PHP diversi da `index.php`.

## B. Server classico (VPS, Forge, Ploi, hosting con SSH)

- Document root su `public/` (mai sulla cartella principale).
- PHP 8.3+ con OPcache, `expose_php=Off`, `display_errors=Off`.
- Copia `.env.example` in `.env`, compila i segreti, `chmod 600 .env`.
- Primo avvio: `php artisan key:generate`, `php artisan migrate --seed --force`, `php artisan torrente:create-admin ...`.
- Ogni aggiornamento: `./deploy.sh` (controlla `APP_ENV`/`APP_DEBUG`, installa senza dipendenze di sviluppo, verifica le vulnerabilità note, migra, ottimizza).
- Cron: `* * * * * php /percorso/artisan schedule:run` e un processo `php artisan queue:work` (supervisor o systemd).

## Checklist prima di andare online

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL` in https
- [ ] Certificato HTTPS valido (l'app invia HSTS solo in produzione su HTTPS)
- [ ] Utente del database dedicato, senza privilegi da amministratore
- [ ] Backup giornalieri di database e `storage/app/public` (con prova di ripristino)
- [ ] App OAuth di Google e GitHub con redirect `APP_URL/auth/{google|github}/callback`
- [ ] `php artisan torrente:fetch-media` per avere le miniature sul proprio server, poi `TORRENTE_EXTRA_IMG_HOSTS=` vuoto
- [ ] Privacy Policy e Cookie Policy riviste (nome dell'hosting, sede dei server)
- [ ] Ogni account della redazione ha configurato la verifica in due passaggi

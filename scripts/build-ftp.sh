#!/usr/bin/env bash
# Crea il pacchetto pronto da caricare via FTP (FileZilla) su un hosting PHP
# senza terminale: vendor incluso, database SQLite già popolato, .env di
# produzione con chiave nuova e un utente admin con password casuale.
#
# Uso:  scripts/build-ftp.sh https://sandbox.example.it [cartella-output]
#       DEEPL_API_KEY=xxx:fx scripts/build-ftp.sh …   → zip con i contenuti già tradotti
# Esce: <output>/il-torrente-parma-ftp.zip  +  <output>/CREDENZIALI-ADMIN.txt
#       (le credenziali NON sono nello zip e non vanno mai committate)
set -euo pipefail

APP_URL="${1:?Indica l indirizzo del sito, es. https://sandbox.example.it}"
OUT="$(mkdir -p "${2:-dist}" && cd "${2:-dist}" && pwd)"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@consorziomrwolf.com}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
WORK="$(mktemp -d)"
APP="$WORK/il-torrente-parma"
trap '[[ -n "${KEEP:-}" ]] || rm -rf "$WORK"' EXIT

echo "→ Copio i file del progetto"
mkdir -p "$APP"
(cd "$ROOT" && git ls-files --cached --others --exclude-standard -z \
  | xargs -0 ls -d 2>/dev/null | tar -cf - -T -) | tar -xf - -C "$APP"
# Fuori dal pacchetto: test, CI, Docker, sorgenti di sviluppo
rm -rf "$APP"/{tests,.github,docker,Dockerfile,docker-compose.yml,.dockerignore,deploy.sh,scripts,phpunit.xml,pint.json,node_modules,dist}

echo "→ Installo le dipendenze PHP (senza pacchetti di sviluppo)"
composer install --working-dir="$APP" --no-dev --prefer-dist --optimize-autoloader \
  --no-interaction --no-progress --quiet

# Se composer ha usato i sorgenti git, togli storia e file di sviluppo dei pacchetti
# (solo cartelle di primo livello di ogni pacchetto: tests, docs, .git…).
find "$APP/vendor" -mindepth 3 -maxdepth 3 -type d \
  \( -name .git -o -name .github -o -name tests -o -name test_files -o -name docs -o -name bin -path '*/laravel/framework/bin' \) \
  -prune -exec rm -rf {} +
find "$APP/vendor" -name .git -type d -prune -exec rm -rf {} +

echo "→ Scrivo il .env di produzione"
SECURE=false; [[ "$APP_URL" == https://* ]] && SECURE=true
cat > "$APP/.env" <<ENV
APP_NAME="Il Torrente"
APP_ENV=production
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_DEBUG=false
APP_URL=${APP_URL%/}
APP_TIMEZONE=Europe/Rome
APP_LOCALE=it
APP_FALLBACK_LOCALE=it
APP_MAINTENANCE_DRIVER=file

LOG_CHANNEL=daily
LOG_LEVEL=warning

# SQLite: il file è database/database.sqlite, già popolato.
DB_CONNECTION=sqlite

SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=${SECURE}
CACHE_STORE=file
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
PUBLIC_DISK_IN_WEBROOT=true

# Posta: con "log" le email (conferma indirizzo, recupero password) finiscono in storage/logs.
# Per inviarle davvero usa l'SMTP dell'hosting e poi metti TORRENTE_REQUIRE_VERIFIED_EMAIL=true.
MAIL_MAILER=log
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS="no-reply@example.com"
MAIL_FROM_NAME="Il Torrente"

TORRENTE_EMAIL_LOGIN=true
TORRENTE_REQUIRE_VERIFIED_EMAIL=false

# Traduzione automatica di articoli e pagine nelle lingue del menu (chiave DeepL API Free).
DEEPL_API_KEY=${DEEPL_API_KEY:-}

ADMIN_REQUIRE_2FA=true
TORRENTE_EXTRA_IMG_HOSTS=

# Login social facoltativi: compila e ricarica il .env via FTP per attivarli (vedi FTP.md).
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
APPLE_CLIENT_ID=
APPLE_TEAM_ID=
APPLE_KEY_ID=
APPLE_PRIVATE_KEY=storage/app/private/apple-authkey.p8
MICROSOFT_CLIENT_ID=
MICROSOFT_CLIENT_SECRET=
MICROSOFT_TENANT=common
DISQUS_CLIENT_ID=
DISQUS_CLIENT_SECRET=
ENV

echo "→ Creo e popolo il database SQLite"
rm -f "$APP/database/database.sqlite"
touch "$APP/database/database.sqlite"
(cd "$APP" && php artisan migrate --force --seed --no-interaction >/dev/null)

PASSWORD="$(php -r 'echo rtrim(strtr(base64_encode(random_bytes(15)), "+/", "xy"), "=");')-Aa1!"
(cd "$APP" && TORRENTE_ADMIN_PASSWORD="$PASSWORD" php artisan torrente:create-admin "$ADMIN_EMAIL" -q)

if [[ -n "${DEEPL_API_KEY:-}" ]]; then
  echo "→ Traduco i contenuti con DeepL"
  (cd "$APP" && php artisan torrente:translate --no-interaction) || echo "  (alcune traduzioni non sono riuscite: verranno fatte alla prima visita)"
fi

echo "→ Pulisco cache e log"
(cd "$APP" && php artisan optimize:clear -q)
rm -rf "$APP"/storage/logs/*.log "$APP"/storage/framework/{sessions,cache/data,views}/*
mkdir -p "$APP"/storage/framework/{sessions,cache/data,views} "$APP"/storage/logs "$APP"/storage/app/{public,private} "$APP"/public/files
touch "$APP"/storage/logs/.gitkeep

echo "→ Creo lo zip"
rm -f "$OUT/il-torrente-parma-ftp.zip"
(cd "$WORK" && zip -qr -X "$OUT/il-torrente-parma-ftp.zip" il-torrente-parma)

cat > "$OUT/CREDENZIALI-ADMIN.txt" <<CRED
Il Torrente — accesso redazione (NON condividere, NON caricare via FTP)

Indirizzo: ${APP_URL%/}/admin
Email:     ${ADMIN_EMAIL}
Password:  ${PASSWORD}

Al primo accesso ti verrà chiesto di attivare la verifica in due passaggi
con un'app (Google Authenticator, Authy, 1Password…). Poi cambia la password
dal tuo profilo.
CRED
chmod 600 "$OUT/CREDENZIALI-ADMIN.txt"

echo "✓ Fatto: $OUT/il-torrente-parma-ftp.zip ($(du -h "$OUT/il-torrente-parma-ftp.zip" | cut -f1))"
echo "  Credenziali admin in $OUT/CREDENZIALI-ADMIN.txt"

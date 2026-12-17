#!/usr/bin/env bash
# Controlli di compatibilità che bloccano il merge (job "compatibilita" della CI).
# Si può lanciare anche in locale: bash scripts/verifica-compatibilita.sh
set -uo pipefail
cd "$(dirname "$0")/.."

errori=0
errore() { echo "::error::$*"; errori=$((errori + 1)); }
ok() { echo "OK  $*"; }

# 1. Una sola versione di PHP in tutto il progetto (composer, Docker, CI).
php_composer=$(php -r '$j=json_decode(file_get_contents("composer.json"),true); echo $j["config"]["platform"]["php"] ?? "";' | cut -d. -f1,2)
php_minima=$(php -r '$j=json_decode(file_get_contents("composer.json"),true); preg_match("/(\d+\.\d+)/",$j["require"]["php"] ?? "",$m); echo $m[1] ?? "";')
php_docker=$(sed -nE 's/^FROM php:([0-9]+\.[0-9]+).*/\1/p' Dockerfile | head -1)
php_ci=$(grep -hoE "php-version: *'?[0-9]+\.[0-9]+" .github/workflows/*.yml | grep -oE '[0-9]+\.[0-9]+' | sort -u)
if [ -z "$php_composer" ]; then
  errore "composer.json: manca config.platform.php (serve a bloccare dipendenze per la versione di PHP sbagliata)"
fi
for v in "$php_minima" "$php_docker" $php_ci; do
  if [ "$v" != "$php_composer" ]; then
    errore "versioni PHP diverse: composer platform=$php_composer, require=$php_minima, Dockerfile=$php_docker, CI=$(echo $php_ci)"
    break
  fi
done
[ "$errori" -eq 0 ] && ok "PHP $php_composer ovunque (composer, Dockerfile, CI)"

# 2. composer.lock allineato a composer.json.
if composer validate --strict --no-check-publish --no-interaction >/dev/null 2>&1; then
  ok "composer.json e composer.lock allineati"
else
  composer validate --strict --no-check-publish --no-interaction
  errore "composer.lock non corrisponde a composer.json: lancia 'composer update --lock' e committa il lock"
fi

# 3. Nessun segno di conflitto di merge dimenticato.
if conflitti=$(git grep -nE '^(<<<<<<< |>>>>>>> |=======$)' -- ':!*.md' ':!*.lock' ':!vendor' 2>/dev/null) && [ -n "$conflitti" ]; then
  echo "$conflitti"
  errore "ci sono segni di conflitto di merge (<<<<<<< / >>>>>>>) nei file"
else
  ok "nessun conflitto di merge dimenticato"
fi

# 4. Il codice Drupal (fuori dai test Laravel) è PHP valido.
while IFS= read -r -d '' f; do
  php -l "$f" >/dev/null 2>&1 || { php -l "$f"; errore "errore di sintassi in $f"; }
done < <(find drupal -type f \( -name '*.php' -o -name '*.module' -o -name '*.theme' -o -name '*.install' -o -name '*.inc' \) -print0)
ok "sintassi PHP del codice Drupal"

# 5. Ogni modulo/tema Drupal dichiara le versioni di Drupal supportate.
for info in drupal/*/*.info.yml; do
  grep -qE '^core_version_requirement:' "$info" || errore "$info: manca core_version_requirement"
done
ok "core_version_requirement presente in tutti i moduli e temi"

if [ "$errori" -gt 0 ]; then
  echo "$errori controlli falliti: il merge resta bloccato finché non vengono corretti."
  exit 1
fi
echo "Tutti i controlli di compatibilità sono passati."

#!/usr/bin/env bash
# Eseguire dalla radice del progetto Drupal DDEV.
set -euo pipefail
src="$(cd "$(dirname "$0")" && pwd)/il_torrente"
dest=web/themes/custom/il_torrente
if [[ ! -f .ddev/config.yaml || ! -f web/core/lib/Drupal.php ]]; then
  echo "Apri prima la radice del progetto Drupal DDEV con docroot web." >&2
  exit 1
fi
if [[ -e "$dest" || -L "$dest" ]]; then
  diff -qr "$src" "$dest" || { echo "Tema locale diverso. Nessun file sovrascritto." >&2; exit 1; }
fi
ddev start
old=$(ddev drush php:eval 'echo \Drupal::config("system.theme")->get("default");')
[[ "$old" =~ ^[a-zA-Z0-9_]+$ ]] || { echo "Tema attivo non identificato: $old" >&2; exit 1; }
echo "Tema precedente: $old"
if [[ "$old" != il_torrente ]]; then
  echo "Per ripristinarlo: ddev drush config:set system.theme default $old -y && ddev drush cr"
fi
mkdir -p web/themes/custom
if [[ ! -e "$dest" ]]; then cp -R "$src" "$dest"; fi
ddev drush cr
ddev drush theme:enable il_torrente -y
ddev drush config:set system.theme default il_torrente -y
ddev drush cr
ddev drush config:get system.theme
ddev launch

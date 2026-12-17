#!/usr/bin/env bash
set -euo pipefail
umask 077
mode="${1:-audit}"
[[ "$mode" == audit || "$mode" == prepare || "$mode" == backup ]] || { echo 'Uso: bash torrente-drupal-privacy/run.sh [audit|prepare|backup]'; exit 2; }
[[ -f .ddev/config.yaml && -f torrente-drupal-privacy/privacy.php ]] || { echo 'Eseguire dalla radice del progetto Drupal DDEV, dopo aver estratto la cartella.'; exit 2; }
command -v ddev >/dev/null || { echo 'DDEV non trovato.'; exit 2; }
# Output only outside project; do not commit evidence or backups.
out="$HOME/torrente-privacy-evidenze/$(date +%Y%m%d-%H%M%S)-$$"
mkdir -p "$out"; chmod 700 "$out"
if [[ "$mode" == backup || "$mode" == prepare ]]; then
  echo 'Operazione locale: verificare di essere nel progetto Drupal di test corretto.'
  read -r -p 'Digitare LOCALE per confermare: ' answer
  [[ "$answer" == LOCALE ]] || { echo 'Annullato.'; exit 2; }
  ddev export-db --file="$out/db.sql.gz"
  chmod 600 "$out/db.sql.gz"
  gzip -t "$out/db.sql.gz"
  echo 'Dump DB creato e compressione verificata; non equivale a prova di ripristino o backup completo.'
  [[ "$mode" == backup ]] && { echo "Backup locale: $out"; exit 0; }
fi
# Drupal bootstrap required; if site not running, stop without provisioning or installation.
ddev exec env TORRENTE_MODE="$mode" TORRENTE_LOCAL_APPROVAL=YES vendor/bin/drush php:script /var/www/html/torrente-drupal-privacy/privacy.php | tee "$out/audit.json"
# Audit dependencies separately, report non-zero status without declaring success.
set +e
ddev composer audit --format=json > "$out/composer-audit.json" 2> "$out/composer-audit-errors.txt"
status=$?
set -e
printf 'composer_audit_exit=%s\n' "$status" > "$out/composer-status.txt"
echo "Evidenze: $out"
echo 'Rivedere i report prima di inviarli. Non condividere il dump. Non sono stati pubblicati testi o eseguiti test browser/restore.'

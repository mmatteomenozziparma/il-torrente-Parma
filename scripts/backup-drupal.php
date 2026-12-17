<?php

/**
 * Backup verificato di un sito Drupal: database + file caricati.
 *
 * Uso:
 *   php scripts/backup-drupal.php <cartella-drupal> [cartella-backup] [--tieni=30] [--senza-file]
 *
 * <cartella-drupal> è la cartella del progetto (quella con web/) oppure direttamente web/.
 * Legge la connessione al database da web/sites/default/settings.php, come fa Drupal.
 *
 * Database supportati:
 *   - SQLite: copia con l'API di backup di SQLite (coerente anche a sito acceso),
 *     poi PRAGMA integrity_check sulla copia e confronto del numero di righe
 *     delle tabelle principali con l'originale.
 *   - MySQL/MariaDB: mysqldump --single-transaction, poi controllo che il dump sia completo.
 *   - PostgreSQL: pg_dump in formato custom, poi pg_restore --list.
 *
 * Ogni backup finisce in <cartella-backup>/<data-ora>/ con un file SHA256SUMS.
 * Se un controllo fallisce lo script esce con codice 1 e la cartella resta marcata "-NON-VALIDO".
 * Tiene gli ultimi N backup validi (predefinito 30) e cancella i più vecchi.
 */

declare(strict_types=1);

const TABELLE_DA_CONFRONTARE = ['node', 'node_field_data', 'users', 'taxonomy_term_data', 'media', 'file_managed', 'path_alias'];

function esci(string $messaggio): never
{
    fwrite(STDERR, "ERRORE: {$messaggio}\n");
    exit(1);
}

function info(string $messaggio): void
{
    echo $messaggio, "\n";
}

function esegui(array $comando, array $env = []): void
{
    $processo = proc_open($comando, [1 => STDOUT, 2 => STDERR], $pipes, null, $env + getenv());
    if (! is_resource($processo) || proc_close($processo) !== 0) {
        esci('comando fallito: '.implode(' ', array_map('escapeshellarg', $comando)));
    }
}

function esegui_su_file(array $comando, string $destinazione, array $env = []): void
{
    $out = fopen($destinazione, 'wb') ?: esci("non posso scrivere {$destinazione}");
    $processo = proc_open($comando, [1 => $out, 2 => STDERR], $pipes, null, $env + getenv());
    if (! is_resource($processo) || proc_close($processo) !== 0) {
        esci('comando fallito: '.$comando[0]);
    }
    fclose($out);
}

function gzip_file(string $sorgente): string
{
    $destinazione = $sorgente.'.gz';
    $in = fopen($sorgente, 'rb');
    $out = gzopen($destinazione, 'wb6');
    while (! feof($in)) {
        gzwrite($out, fread($in, 1 << 20));
    }
    fclose($in);
    gzclose($out);
    // Il file compresso deve restituire esattamente l'originale.
    if (hash_file('sha256', 'compress.zlib://'.$destinazione) !== hash_file('sha256', $sorgente)) {
        esci("la copia compressa {$destinazione} non corrisponde all'originale");
    }
    unlink($sorgente);

    return $destinazione;
}

/** Stessa collation che Drupal registra sulle sue connessioni SQLite. */
function apri_sqlite(string $percorso, int $flag): SQLite3
{
    $db = new SQLite3($percorso, $flag);
    $db->busyTimeout(10000);
    $db->createCollation('NOCASE_UTF8', fn ($a, $b) => strcmp(mb_strtolower((string) $a), mb_strtolower((string) $b)));

    return $db;
}

function conta_righe(SQLite3 $db, string $prefisso): array
{
    $conteggi = [];
    foreach (TABELLE_DA_CONFRONTARE as $tabella) {
        $nome = $prefisso.$tabella;
        $esiste = $db->querySingle("SELECT count(*) FROM sqlite_master WHERE type='table' AND name='".SQLite3::escapeString($nome)."'");
        if ($esiste) {
            $conteggi[$nome] = (int) $db->querySingle('SELECT count(*) FROM "'.$nome.'"');
        }
    }

    return $conteggi;
}

function backup_sqlite(array $db, string $web, string $cartella): string
{
    if (! class_exists(SQLite3::class)) {
        esci("serve l'estensione PHP sqlite3");
    }
    $sorgente = $db['database'];
    if (! str_starts_with($sorgente, '/')) {
        $sorgente = $web.'/'.$sorgente;
    }
    if (! is_file($sorgente)) {
        esci("database SQLite non trovato: {$sorgente}");
    }
    $prefisso = (string) ($db['prefix'] ?? '');
    $copia = $cartella.'/database.sqlite';

    $origine = apri_sqlite($sorgente, SQLITE3_OPEN_READONLY);
    $destinazione = apri_sqlite($copia, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
    if (! $origine->backup($destinazione)) {
        esci('backup SQLite non riuscito: '.$origine->lastErrorMsg());
    }
    $attesi = conta_righe($origine, $prefisso);
    $origine->close();

    $esito = $destinazione->querySingle('PRAGMA integrity_check');
    if ($esito !== 'ok') {
        esci("integrity_check sulla copia: {$esito}");
    }
    $trovati = conta_righe($destinazione, $prefisso);
    $destinazione->exec('PRAGMA journal_mode=DELETE');
    $destinazione->close();

    if ($trovati !== $attesi) {
        esci('righe diverse tra originale e copia: '.json_encode(['originale' => $attesi, 'copia' => $trovati]));
    }
    if (empty($trovati[$prefisso.'node']) && empty($trovati[$prefisso.'users'])) {
        esci('la copia non contiene né nodi né utenti: è davvero il database del sito?');
    }
    foreach ($trovati as $tabella => $n) {
        info("  {$tabella}: {$n} righe");
    }

    return gzip_file($copia);
}

function backup_mysql(array $db, string $cartella): string
{
    $dump = $cartella.'/database.sql';
    $comando = ['mysqldump', '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces',
        '--default-character-set=utf8mb4', '-h', (string) ($db['host'] ?? 'localhost'), '-u', (string) $db['username']];
    if (! empty($db['port'])) {
        array_push($comando, '-P', (string) $db['port']);
    }
    $comando[] = (string) $db['database'];
    esegui_su_file($comando, $dump, ['MYSQL_PWD' => (string) ($db['password'] ?? '')]);

    $coda = file_get_contents($dump, false, null, max(0, filesize($dump) - 200));
    if (! str_contains((string) $coda, 'Dump completed')) {
        esci('il dump MySQL non risulta completo');
    }
    $tabelle = 0;
    $f = fopen($dump, 'rb');
    while (($riga = fgets($f)) !== false) {
        $tabelle += str_starts_with($riga, 'CREATE TABLE') ? 1 : 0;
    }
    fclose($f);
    if ($tabelle < 10) {
        esci("il dump contiene solo {$tabelle} tabelle");
    }
    info("  {$tabelle} tabelle nel dump");

    return gzip_file($dump);
}

function backup_pgsql(array $db, string $cartella): string
{
    $dump = $cartella.'/database.pgdump';
    $comando = ['pg_dump', '-Fc', '-h', (string) ($db['host'] ?? 'localhost'), '-U', (string) $db['username'], '-f', $dump];
    if (! empty($db['port'])) {
        array_push($comando, '-p', (string) $db['port']);
    }
    $comando[] = (string) $db['database'];
    esegui($comando, ['PGPASSWORD' => (string) ($db['password'] ?? '')]);
    esegui_su_file(['pg_restore', '--list', $dump], $cartella.'/database.pgdump.indice');

    return $dump;
}

function backup_file_caricati(string $web, array $settings, string $cartella): ?string
{
    $percorsi = [];
    $pubblici = $settings['file_public_path'] ?? 'sites/default/files';
    $percorsi[] = str_starts_with($pubblici, '/') ? $pubblici : $web.'/'.$pubblici;
    if (! empty($settings['file_private_path'])) {
        $privati = $settings['file_private_path'];
        $percorsi[] = str_starts_with($privati, '/') ? $privati : $web.'/'.$privati;
    }
    $percorsi = array_values(array_filter(array_map('realpath', $percorsi)));
    if ($percorsi === []) {
        return null;
    }
    $archivio = $cartella.'/file.tar.gz';
    // css/js/php sono cache che Drupal rigenera da solo.
    $comando = ['tar', '-czf', $archivio, '--exclude=*/css/css_*', '--exclude=*/js/js_*', '--exclude=*/php/twig', '--exclude=*/styles'];
    foreach ($percorsi as $p) {
        array_push($comando, '-C', dirname($p), basename($p));
    }
    esegui($comando);
    esegui_su_file(['tar', '-tzf', $archivio], $cartella.'/file.indice.txt');
    $voci = count(file($cartella.'/file.indice.txt'));
    info("  {$voci} voci nell'archivio dei file caricati");

    return $archivio;
}

// --- Argomenti ---------------------------------------------------------------

$posizionali = [];
$tieni = 30;
$conFile = true;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--tieni=')) {
        $tieni = max(1, (int) substr($arg, 8));
    } elseif ($arg === '--senza-file') {
        $conFile = false;
    } elseif (str_starts_with($arg, '--')) {
        esci("opzione sconosciuta {$arg}");
    } else {
        $posizionali[] = $arg;
    }
}
if ($posizionali === []) {
    esci('uso: php backup-drupal.php <cartella-drupal> [cartella-backup] [--tieni=30] [--senza-file]');
}

$progetto = realpath($posizionali[0]) ?: esci("cartella non trovata: {$posizionali[0]}");
$web = is_file($progetto.'/web/sites/default/settings.php') ? $progetto.'/web' : $progetto;
$fileSettings = $web.'/sites/default/settings.php';
if (! is_file($fileSettings)) {
    esci("non trovo sites/default/settings.php sotto {$progetto}");
}
$home = getenv('HOME') ?: sys_get_temp_dir();
$radiceBackup = $posizionali[1] ?? $home.'/Backup/drupal-'.basename($progetto);

// --- Legge settings.php come fa Drupal ------------------------------------------

$letto = (static function (string $file, string $app_root): array {
    $site_path = 'sites/default';
    $databases = [];
    $settings = [];
    $config = [];
    $config_directories = [];
    if (! defined('DRUPAL_ROOT')) {
        define('DRUPAL_ROOT', $app_root);
    }
    chdir($app_root);
    require $file;

    return [$databases, $settings];
})($fileSettings, $web);
[$databases, $settings] = $letto;
$db = $databases['default']['default'] ?? esci('nessun database "default" in settings.php');
$driver = (string) ($db['driver'] ?? '');

// --- Backup ------------------------------------------------------------------------

if (! is_dir($radiceBackup) && ! mkdir($radiceBackup, 0700, true)) {
    esci("non posso creare {$radiceBackup}");
}
// Una cartella nuova per ogni backup: mai scrivere sopra un backup esistente.
while (! @mkdir($cartella = $radiceBackup.'/'.date('Y-m-d_H-i-s'), 0700)) {
    if (! is_dir($cartella)) {
        esci("non posso creare {$cartella}");
    }
    sleep(1);
}
info("Backup di {$web} ({$driver}) in {$cartella}");

register_shutdown_function(static function () use ($cartella): void {
    if (! is_file($cartella.'/SHA256SUMS') && is_dir($cartella)) {
        rename($cartella, $cartella.'-NON-VALIDO');
        fwrite(STDERR, "Backup NON valido: lasciato in {$cartella}-NON-VALIDO\n");
    }
});

$prodotti = [];
$prodotti[] = match ($driver) {
    'sqlite' => backup_sqlite($db, $web, $cartella),
    'mysql' => backup_mysql($db, $cartella),
    'pgsql' => backup_pgsql($db, $cartella),
    default => esci("driver database non supportato: {$driver}"),
};
if ($conFile && ($archivio = backup_file_caricati($web, $settings, $cartella))) {
    $prodotti[] = $archivio;
}

file_put_contents($cartella.'/INFO.txt', implode("\n", [
    'Sito: '.$web,
    'Database: '.$driver,
    'Creato: '.date('c'),
    'Ripristino: vedi docs/BACKUP-DATABASE.md nel repository il-torrente-parma',
])."\n");
$somme = '';
foreach ($prodotti as $p) {
    $somme .= hash_file('sha256', $p).'  '.basename($p)."\n";
}
file_put_contents($cartella.'/SHA256SUMS', $somme);

// --- Rotazione: tiene gli ultimi N backup validi -------------------------------------

$validi = glob($radiceBackup.'/[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]_[0-9][0-9]-[0-9][0-9]-[0-9][0-9]', GLOB_ONLYDIR) ?: [];
sort($validi);
foreach (array_slice($validi, 0, max(0, count($validi) - $tieni)) as $vecchio) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($vecchio, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $voce) {
        $voce->isDir() ? rmdir($voce->getPathname()) : unlink($voce->getPathname());
    }
    rmdir($vecchio);
}

info("Backup verificato: {$cartella}");

<?php

/**
 * Elenca le estensioni in drupal/ che dichiarano compatibilità con la versione
 * principale di Drupal indicata (es. 12). Usato dalla CI per installarle davvero.
 *
 * Uso: php scripts/drupal-ci-estensioni.php 12 module|theme
 */
[$_, $major, $tipo] = $argv + [null, null, null];
foreach (glob(__DIR__.'/../drupal/*/*.info.yml') as $info) {
    $testo = file_get_contents($info);
    if (! preg_match('/^type:\s*(\S+)/m', $testo, $t) || $t[1] !== $tipo) {
        continue;
    }
    preg_match('/^core_version_requirement:\s*(.+)$/m', $testo, $r);
    $nome = basename($info, '.info.yml');
    $supporta = false;
    foreach (preg_split('/\s*\|\|\s*/', trim($r[1] ?? '')) as $vincolo) {
        if (preg_match('/^[\^~>=]*\s*(\d+)/', $vincolo, $m) && ((int) $m[1] === (int) $major || (str_starts_with($vincolo, '>=') && (int) $m[1] <= (int) $major))) {
            $supporta = true;
        }
    }
    if ($supporta) {
        echo $nome, "\n";
    } else {
        fwrite(STDERR, "::warning::{$nome} non dichiara Drupal {$major}: non viene installato nella prova.\n");
    }
}

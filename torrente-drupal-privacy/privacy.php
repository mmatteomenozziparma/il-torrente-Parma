<?php

/** Drush php:script. Only reads by default; optional preparation is local-only. */
use Drupal\Core\Site\Settings;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;

$mode = getenv('TORRENTE_MODE') ?: 'audit';
if (! in_array($mode, ['audit', 'prepare'], true)) {
    throw new RuntimeException('Modalità non valida.');
}
if (! Drupal::hasService('entity_type.manager') || ! Drupal::moduleHandler()->moduleExists('node')) {
    throw new RuntimeException('Installazione Drupal con Node necessaria.');
}
$etm = Drupal::entityTypeManager();
$nodeStorage = $etm->getStorage('node');
$mods = array_keys(Drupal::moduleHandler()->getModuleList());
sort($mods);
$roles = [];
foreach ($etm->getStorage('user_role')->loadMultiple() as $role) {
    $perms = $role->getPermissions();
    sort($perms);
    $roles[] = ['id' => $role->id(), 'admin' => $role->isAdmin(), 'permissions' => $perms];
}
$private = Settings::get('file_private_path', '');
$root = realpath(Drupal::root());
$privateReal = $private ? realpath($private) : false;
$outside = $privateReal && $root && $privateReal !== $root && ! str_starts_with($privateReal, $root.DIRECTORY_SEPARATOR);
$pages = [
    'Privacy Policy' => 'privacy-policy',
    'Cookie Policy' => 'cookie-policy',
    'Diritti e rettifiche' => 'diritti-e-rettifiche',
];
$templates = [
    'Privacy Policy' => 'BOZZA NON PUBBLICABILE — Il Torrente. Titolare, sede, contatti privacy, DPO se nominato: [DA CONFERMARE]. Dominio: [DA COMPILARE]. Navigazione e sicurezza: dati, finalità, base, destinatari e tempi [DA COMPILARE]. Contatti, account, commenti, newsletter, statistiche e altri servizi: descrivere solo funzioni attive. Per i contenuti giornalistici verificare le regole applicabili. Indicare destinatari, trasferimenti e garanzie, conservazione, conferimento, diritti, eventuali decisioni automatizzate, fonti dei dati se dovute, reclamo al Garante. Riferimento interno: TOR-01.01 e TOR-06.09. Approvazione e data [DA COMPILARE].',
    'Cookie Policy' => 'BOZZA NON PUBBLICABILE — Titolare [DA CONFERMARE]. Inventario reale: [nome, dominio, provider, finalità, durata, categoria, trasferimenti]. Distinguere strumenti tecnici ed altri tracciamenti. I tracciamenti soggetti a consenso si attivano solo dopo scelta valida; controllo revoca [DA CONFIGURARE]. Verificare rete e storage prima della scelta, dopo rifiuto, accettazione selettiva e revoca. Riferimenti: TOR-01.03 e TOR-06.03. Data e approvazione [DA COMPILARE].',
    'Diritti e rettifiche' => 'BOZZA NON PUBBLICABILE — Per richieste privacy scrivere a [CONTATTO DA VALIDARE]; per rettifiche indicare articolo, URL, contestazione e recapito. Non inviare materiali riservati tramite canali pubblici; usare [CANALE SICURO]. Le richieste sono valutate secondo la disciplina applicabile, nel rispetto della libertà di informazione e dei diritti. Riferimento: procedura di rettifica del progetto. Reclamo al Garante: www.garanteprivacy.it. Approvazione [DA COMPILARE].',
];
$report = ['drupal_version' => Drupal::VERSION, 'modules_enabled' => $mods, 'roles' => $roles,
    'private_files' => ['configured' => (bool) $private, 'exists' => (bool) $privateReal, 'outside_drupal_root' => (bool) $outside, 'access_test' => 'NON ESEGUITO'],
    'public_files' => ['directory_exists' => is_dir('public://'), 'default_scheme' => Drupal::config('system.file')->get('default_scheme'), 'access_test' => 'NON ESEGUITO'],
    'trusted_hosts_configured' => (bool) Settings::get('trusted_host_patterns', []),
    'cmp_candidates_present' => array_values(array_intersect($mods, ['klaro', 'eu_cookie_compliance', 'cookies', 'cookieconsent'])),
    'api_modules_present' => array_values(array_intersect($mods, ['jsonapi', 'rest', 'serialization', 'simple_oauth'])),
    'moderation_enabled' => in_array('content_moderation', $mods, true),
    'pages' => [], 'actions' => [], 'tests_not_run' => ['consent network and storage', 'role and file negative access', 'restore isolated', 'publication approval']];
// Stop modifications unless explicitly started by the DDEV wrapper and verified local.
if ($mode === 'prepare') {
    if (getenv('IS_DDEV_PROJECT') !== 'true' || getenv('TORRENTE_LOCAL_APPROVAL') !== 'YES') {
        throw new RuntimeException('Scrittura consentita soltanto in DDEV locale, con conferma esplicita.');
    }
    $types = $etm->getStorage('node_type');
    if (! $types->load('page')) {
        throw new RuntimeException('Tipo page non presente: nessuna modifica eseguita.');
    }
    $fields = Drupal::service('entity_field.manager')->getFieldDefinitions('node', 'page');
    if (! isset($fields['body'])) {
        throw new RuntimeException('Campo body assente: nessuna modifica eseguita.');
    }
    // Refuse to create potentially publishable content under an unknown moderation workflow.
    if (in_array('content_moderation', $mods, true)) {
        $workflow = Drupal::service('content_moderation.moderation_information')->getWorkflowForEntityTypeAndBundle('node', 'page');
        if ($workflow) {
            throw new RuntimeException('Workflow di moderazione attivo sulle pagine: creare bozze dal workflow verificato, nessuna modifica.');
        }
    }
    if (! $etm->getStorage('filter_format')->load('plain_text')) {
        throw new RuntimeException('Formato plain_text assente: nessuna modifica.');
    }
}
foreach ($pages as $title => $slug) {
    // Recognize existing migrated pages by title OR alias; never overwrite.
    $ids = $nodeStorage->getQuery()->accessCheck(false)->condition('title', $title)->execute();
    if ($etm->hasDefinition('path_alias')) {
        $aliases = $etm->getStorage('path_alias')->loadByProperties(['alias' => '/'.$slug]);
        foreach ($aliases as $alias) {
            if (preg_match('~^/node/(\d+)$~', $alias->getPath(), $m)) {
                $ids[] = (int) $m[1];
            }
        }
    }
    $ids = array_values(array_unique($ids));
    if ($ids) {
        foreach ($nodeStorage->loadMultiple($ids) as $node) {
            $report['pages'][] = ['title' => $title, 'id' => $node->id(), 'published' => $node->isPublished(), 'action' => 'existing_not_modified'];
        }

        continue;
    }
    if ($mode === 'audit') {
        $report['pages'][] = ['title' => $title, 'action' => 'missing_or_different_title'];

        continue;
    }
    $node = Node::create(['type' => 'page', 'title' => $title, 'status' => 0, 'uid' => 0, 'promote' => 0, 'sticky' => 0, 'body' => ['value' => $templates[$title], 'format' => 'plain_text']]);
    $violations = $node->validate();
    if ($violations->count()) {
        $report['pages'][] = ['title' => $title, 'action' => 'validation_failed'];

        continue;
    }
    $node->save();
    if ($node->isPublished()) {
        $node->setUnpublished()->save();
        throw new RuntimeException('Stato inatteso: bozza riportata a non pubblicata. Verificare hook personalizzati.');
    }
    $report['pages'][] = ['title' => $title, 'id' => $node->id(), 'published' => false, 'action' => 'draft_created'];
    // Disabled link, never exposed until the page is approved and published.
    if (in_array('menu_link_content', $mods, true) && $etm->getStorage('menu')->load('footer')) {
        $links = $etm->getStorage('menu_link_content')->loadByProperties(['menu_name' => 'footer', 'title' => $title]);
        if (! $links) {
            MenuLinkContent::create(['title' => $title, 'menu_name' => 'footer', 'link' => ['uri' => 'entity:node/'.$node->id()], 'enabled' => false, 'expanded' => false])->save();
            $report['actions'][] = 'Disabled footer link created: '.$title;
        }
    }
}
if ($mode === 'prepare') {
    // Empty role skeletons only. No account assignment, no permission escalation.
    $proposals = ['torrente_giornalista' => 'Torrente – Giornalista', 'torrente_redattore' => 'Torrente – Redattore', 'torrente_direttore' => 'Torrente – Direttore', 'torrente_moderatore' => 'Torrente – Moderatore', 'torrente_privacy' => 'Torrente – Referente privacy'];
    foreach ($proposals as $id => $label) {
        if (! Role::load($id)) {
            Role::create(['id' => $id, 'label' => $label, 'permissions' => [], 'is_admin' => false])->save();
            $report['actions'][] = 'Role skeleton created, no permissions: '.$id;
        } else {
            $report['actions'][] = 'Existing role not modified: '.$id;
        }
    }
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;

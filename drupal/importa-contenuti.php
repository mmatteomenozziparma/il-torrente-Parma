<?php

/**
 * @file
 * Porta i contenuti de Il Torrente in un sito Drupal 12 (anche vuoto), senza Drush.
 *
 * Crea, se mancano: lingue, tipi di contenuto "Articolo" e "Pagina", vocabolari
 * "Sezioni" e "Hashtag", tipi di media (immagine, documento, video), campi,
 * menu principale e prima pagina. Poi importa sezioni, hashtag, miniature, PDF,
 * video, articoli, pagine, testi facili da leggere e traduzioni, e attiva il tema
 * Il Torrente.
 *
 * Si può rilanciare quante volte si vuole: ogni contenuto ha un identificativo
 * (UUID) fisso, quindi viene aggiornato e mai duplicato. Le modifiche fatte a mano
 * in Drupal ai contenuti importati vengono sovrascritte dal rilancio.
 *
 * Uso, dalla cartella del progetto DDEV (quella con .ddev e web):
 *   ddev exec php torrente-sorgente/drupal/importa-contenuti.php
 *
 * Opzioni:
 *   --senza-traduzioni  importa solo l'italiano
 *   --senza-tema        non installa e non attiva il tema Il Torrente
 */

use Drupal\Core\DrupalKernel;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\File\FileExists;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Recipe\Recipe;
use Drupal\Core\Recipe\RecipeRunner;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\file\Entity\File;
use Drupal\filter\Entity\FilterFormat;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\language\Entity\ContentLanguageSettings;
use Drupal\media\Entity\Media;
use Drupal\menu_link_content\Entity\MenuLinkContent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\user\Entity\User;
use Symfony\Component\HttpFoundation\Request;

if (PHP_SAPI !== 'cli') {
  exit("Questo script si lancia solo dal terminale.\n");
}

$options = array_slice($argv, 1);
$withTranslations = !in_array('--senza-traduzioni', $options, TRUE);
$withTheme = !in_array('--senza-tema', $options, TRUE);

$repo = dirname(__DIR__);
$content = $repo . '/database/content';
$mediaDir = $repo . '/public/media';
if (!is_file("$content/articles.json")) {
  fail("Non trovo i contenuti in $content. Lo script deve restare nella cartella drupal/ del repository Il Torrente.");
}

// --- Avvio di Drupal --------------------------------------------------------

$webroot = NULL;
foreach ([getcwd() . '/web', getcwd(), getcwd() . '/docroot'] as $candidate) {
  if (is_file("$candidate/autoload.php") && is_file("$candidate/core/lib/Drupal.php")) {
    $webroot = realpath($candidate);
    break;
  }
}
if (!$webroot) {
  fail("Non trovo Drupal. Lancia lo script dalla cartella del progetto (quella che contiene la cartella web).");
}

// Tema e modulo vanno copiati prima di avviare Drupal, così Drupal li trova subito.
$copied = [];
if ($withTheme) {
  // c5824e…: il tema com'era nella prima versione di questo script (copiato senza segno).
  $copied[] = install_copy(__DIR__ . '/il_torrente', $webroot . '/themes/custom/il_torrente', ['c5824e683021b2af4334a43a2624d09d']);
  $copied[] = install_copy(__DIR__ . '/torrente_portale', $webroot . '/modules/custom/torrente_portale');
}

chdir($webroot);
$autoloader = require $webroot . '/autoload.php';
$request = Request::create('/', 'GET', [], [], [], [
  'SCRIPT_NAME' => '/index.php',
  'SCRIPT_FILENAME' => $webroot . '/index.php',
  'HTTP_HOST' => 'localhost',
  'REMOTE_ADDR' => '127.0.0.1',
]);
$kernel = DrupalKernel::createFromRequest($request, $autoloader, 'prod');
$kernel->boot();
$kernel->preHandle($request);
if (version_compare(\Drupal::VERSION, '11.2', '<')) {
  fail('Serve Drupal 11.2 o successivo (trovato ' . \Drupal::VERSION . ').');
}
$admin = User::load(1);
if (!$admin) {
  fail("Il sito Drupal non è ancora installato: completa prima l'installazione.");
}
\Drupal::service('account_switcher')->switchTo($admin);

say('Drupal ' . \Drupal::VERSION . ' trovato in ' . $webroot);
if ($warning = core_security_warning(\Drupal::VERSION)) {
  say('');
  say('ATTENZIONE SICUREZZA: ' . $warning);
  say('');
}

// --- 1. Moduli --------------------------------------------------------------

step('Moduli');
$modules = ['node', 'text', 'filter', 'field', 'file', 'image', 'link', 'options', 'path', 'taxonomy', 'media', 'media_library', 'views', 'menu_ui', 'menu_link_content', 'block'];
if ($withTranslations) {
  $modules = array_merge($modules, ['language', 'content_translation']);
}
$missing = array_values(array_filter($modules, fn ($m) => !\Drupal::moduleHandler()->moduleExists($m)));
if ($missing) {
  \Drupal::service('module_installer')->install($missing);
  say('Attivati: ' . implode(', ', $missing));
}
else {
  say('Già tutti attivi');
}

// --- 2. Lingue --------------------------------------------------------------

// Codici del sito Laravel => codici Drupal.
$languages = [
  'it' => 'it', 'en' => 'en', 'fr' => 'fr', 'de' => 'de', 'es' => 'es', 'zh' => 'zh-hans',
  'ja' => 'ja', 'ar' => 'ar', 'ro' => 'ro', 'sq' => 'sq', 'sr' => 'sr', 'sr-Latn' => 'sr-latn',
];
if ($withTranslations) {
  step('Lingue');
  // Nomi delle lingue come nel selettore del sito Laravel.
  $labels = [
    'it' => 'Italiano', 'en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch', 'es' => 'Español', 'zh-hans' => '中文',
    'ja' => '日本語', 'ar' => 'العربية', 'ro' => 'Română', 'sq' => 'Shqip', 'sr' => 'Српски', 'sr-latn' => 'Srpski (latinica)',
  ];
  $weight = 0;
  foreach ($languages as $drupal) {
    $language = ConfigurableLanguage::load($drupal);
    if (!$language) {
      $language = $drupal === 'sr-latn'
        ? ConfigurableLanguage::create(['id' => 'sr-latn', 'direction' => 'ltr'])
        : ConfigurableLanguage::createFromLangcode($drupal);
      say("Aggiunta la lingua $drupal");
    }
    $language->setName($labels[$drupal])->setWeight($weight++)->save();
  }
  // Italiano lingua principale, senza prefisso nell'indirizzo; le altre con /en, /fr...
  \Drupal::configFactory()->getEditable('system.site')->set('default_langcode', 'it')->save();
  $prefixes = \Drupal::configFactory()->getEditable('language.negotiation');
  $map = (array) $prefixes->get('url.prefixes');
  foreach ($languages as $laravel => $drupal) {
    $map[$drupal] = $drupal === 'it' ? '' : strtolower($laravel);
  }
  $prefixes->set('url.prefixes', $map)->save();
  say('Italiano impostato come lingua principale');
}
elseif (!\Drupal::languageManager()->getLanguage('it')) {
  // Senza il modulo Lingua i contenuti restano in italiano solo come codice.
  say("Nota: il modulo Lingua non è attivo, i contenuti verranno salvati con il codice 'it'.");
}

// --- 3. Formati di testo ----------------------------------------------------

step('Formati di testo');
foreach (['basic_html_format_editor' => 'basic_html', 'full_html_format_editor' => 'full_html'] as $recipe => $format) {
  if (!\Drupal::entityTypeManager()->getStorage('filter_format')->load($format)) {
    apply_recipe($recipe);
    say("Creato il formato $format");
  }
}
// Gli articoli con tabelle, citazioni o note in piccolo non stanno in Basic HTML.
// Invece di Full HTML (che lascia passare tutto, anche <script>) usano un formato
// con una lista chiusa di tag: quelli che servono e nient'altro.
$allowed = '<p class> <br> <em> <strong> <small> <cite> <blockquote> <ul> <ol> <li> <h2 id> <h3 id> <h4 id> <a href hreflang> <hr> <figure> <figcaption> <table> <thead> <tbody> <tr> <th> <td>';
$torrenteHtml = FilterFormat::load('torrente_html') ?: FilterFormat::create(['format' => 'torrente_html', 'name' => 'Il Torrente HTML', 'weight' => 5]);
$torrenteHtml->setFilterConfig('filter_html', ['status' => TRUE, 'weight' => -10, 'settings' => ['allowed_html' => $allowed, 'filter_html_help' => FALSE, 'filter_html_nofollow' => FALSE]]);
$torrenteHtml->setFilterConfig('filter_url', ['status' => TRUE, 'weight' => 0, 'settings' => ['filter_url_length' => 72]]);
$torrenteHtml->setFilterConfig('filter_htmlcorrector', ['status' => TRUE, 'weight' => 10]);
$torrenteHtml->save();
say('Pronti (Basic HTML e Il Torrente HTML; Full HTML non serve)');

// --- 4. Tipi di media -------------------------------------------------------

step('Tipi di media');
$mediaTypes = ['image' => 'image_media_type', 'document' => 'document_media_type', 'video' => 'local_video_media_type'];
foreach ($mediaTypes as $type => $recipe) {
  if (!\Drupal::entityTypeManager()->getStorage('media_type')->load($type)) {
    apply_recipe($recipe);
    say("Creato il tipo di media $type");
  }
}
$sourceField = fn (string $type) => \Drupal::entityTypeManager()->getStorage('media_type')->load($type)->getSource()->getConfiguration()['source_field'];
say('Pronti');

// --- 5. Vocabolari ----------------------------------------------------------

step('Vocabolari');
foreach (['category' => ['Sezioni', 'Sezioni del giornale'], 'tags' => ['Hashtag', 'Parole chiave degli articoli']] as $vid => [$name, $description]) {
  if (!Vocabulary::load($vid)) {
    Vocabulary::create(['vid' => $vid, 'name' => $name, 'description' => $description, 'langcode' => 'it'])->save();
    say("Creato il vocabolario $name");
  }
}
say('Pronti');

// --- 6. Tipi di contenuto e campi -------------------------------------------

step('Tipi di contenuto e campi');
foreach (['article' => ['Articolo', 'Notizie del giornale'], 'page' => ['Pagina', 'Pagine fisse: chi siamo, privacy, cookie']] as $type => [$name, $description]) {
  if (!NodeType::load($type)) {
    NodeType::create(['type' => $type, 'name' => $name, 'description' => $description, 'langcode' => 'it', 'new_revision' => TRUE, 'display_submitted' => $type === 'article'])->save();
    say("Creato il tipo di contenuto $name");
  }
}

// [tipo di campo, etichetta, impostazioni archivio, impostazioni campo, quantità, traducibile, formatter, widget]
$articleFields = [
  'body' => ['text_with_summary', 'Testo', [], ['display_summary' => TRUE, 'required_summary' => FALSE], 1, TRUE, 'text_default', 'text_textarea_with_summary'],
  'field_category' => ['entity_reference', 'Sezione', ['target_type' => 'taxonomy_term'], ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['category' => 'category']]], -1, FALSE, 'entity_reference_label', 'options_select'],
  'field_image' => ['entity_reference', 'Immagine', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['image' => 'image']]], 1, FALSE, 'entity_reference_entity_view', 'media_library_widget'],
  'field_byline' => ['string', 'Firma', [], [], 1, FALSE, 'string', 'string_textfield'],
  'field_video' => ['link', 'Video', [], ['link_type' => 16, 'title' => 0], 1, FALSE, 'link', 'link_default'],
  'field_source' => ['link', 'Fonte', [], ['link_type' => 16, 'title' => 1], 1, FALSE, 'link', 'link_default'],
  'field_document' => ['entity_reference', 'Documento PDF', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['document' => 'document']]], 1, FALSE, 'entity_reference_entity_view', 'media_library_widget'],
  'field_tags' => ['entity_reference', 'Hashtag', ['target_type' => 'taxonomy_term'], ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['tags' => 'tags'], 'auto_create' => TRUE]], -1, FALSE, 'entity_reference_label', 'entity_reference_autocomplete_tags'],
  'field_easy_body' => ['text_long', 'Versione facile da leggere', [], [], 1, TRUE, 'text_default', 'text_textarea'],
];
$pageFields = ['body' => $articleFields['body']];

foreach (['article' => $articleFields, 'page' => $pageFields] as $bundle => $fields) {
  $form = \Drupal::service('entity_display.repository')->getFormDisplay('node', $bundle);
  $view = \Drupal::service('entity_display.repository')->getViewDisplay('node', $bundle);
  $weight = 0;
  foreach ($fields as $name => [$type, $label, $storageSettings, $fieldSettings, $cardinality, $translatable, $formatter, $widget]) {
    $weight++;
    $storage = FieldStorageConfig::loadByName('node', $name);
    if ($storage && $storage->getType() !== $type) {
      // Es. un vecchio field_image di tipo immagine: Il Torrente usa un riferimento a Media.
      $storage->delete();
      field_purge_batch(100);
      $storage = NULL;
      say("Sostituito il vecchio campo $name");
    }
    if (!$storage) {
      FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'node', 'type' => $type, 'cardinality' => $cardinality, 'settings' => $storageSettings, 'langcode' => 'it'])->save();
    }
    $field = FieldConfig::loadByName('node', $bundle, $name);
    if (!$field) {
      $field = FieldConfig::create(['field_name' => $name, 'entity_type' => 'node', 'bundle' => $bundle, 'label' => $label, 'settings' => $fieldSettings, 'langcode' => 'it']);
      say("Creato il campo $label ($bundle)");
    }
    $field->setTranslatable($translatable)->save();
    if (!$form->getComponent($name)) {
      $form->setComponent($name, ['type' => $widget, 'weight' => $weight]);
    }
    if (!$view->getComponent($name)) {
      $view->setComponent($name, ['type' => $formatter, 'weight' => $weight, 'label' => in_array($name, ['field_source', 'field_document', 'field_video', 'field_easy_body'], TRUE) ? 'above' : 'hidden']);
    }
  }
  $form->save();
  $view->save();

  // Anteprima (teaser) per la prima pagina e gli elenchi.
  $teaser = \Drupal::service('entity_display.repository')->getViewDisplay('node', $bundle, 'teaser');
  if ($teaser->isNew() || !$teaser->getComponent('body')) {
    foreach (array_keys($teaser->getComponents()) as $component) {
      $teaser->removeComponent($component);
    }
    $teaser->setComponent('body', ['type' => 'text_summary_or_trimmed', 'label' => 'hidden', 'weight' => 3, 'settings' => ['trim_length' => 300]]);
    if ($bundle === 'article') {
      $teaser->setComponent('field_image', ['type' => 'entity_reference_entity_view', 'label' => 'hidden', 'weight' => 0, 'settings' => ['view_mode' => 'default']]);
      $teaser->setComponent('field_category', ['type' => 'entity_reference_label', 'label' => 'hidden', 'weight' => 1]);
    }
    $teaser->setStatus(TRUE)->save();
  }
}

if ($withTranslations) {
  foreach (['article', 'page'] as $bundle) {
    $settings = ContentLanguageSettings::loadByEntityTypeBundle('node', $bundle);
    $settings->setDefaultLangcode('it')->setLanguageAlterable(TRUE)->setThirdPartySetting('content_translation', 'enabled', TRUE)->save();
  }
  \Drupal::service('entity_field.manager')->clearCachedFieldDefinitions();
  \Drupal::service('router.builder')->rebuild();
}
say('Pronti');

// --- 7. Sezioni e hashtag ---------------------------------------------------

step('Sezioni e hashtag');
$terms = [];
foreach (read_json("$content/categories.json") as $c) {
  $terms['category:' . $c['slug']] = save_entity('taxonomy_term', "category:{$c['slug']}", [
    'vid' => 'category',
    'langcode' => 'it',
    'name' => $c['name'],
    'description' => ['value' => (string) $c['description'], 'format' => 'plain_text'],
    'weight' => (int) $c['weight'],
    'path' => ['alias' => "/categoria/{$c['slug']}", 'langcode' => 'it'],
  ]);
}
foreach (read_json("$content/tags.json") as $t) {
  $terms['tags:' . $t['slug']] = save_entity('taxonomy_term', "tags:{$t['slug']}", [
    'vid' => 'tags',
    'langcode' => 'it',
    'name' => $t['name'],
    'path' => ['alias' => "/tag/{$t['slug']}", 'langcode' => 'it'],
  ]);
}
say(count($terms) . ' termini');

// --- 8. File e media --------------------------------------------------------

step('Immagini, PDF e video');
$mediaJson = read_json("$content/media.json");
$wpAlt = [];
foreach ($mediaJson as $m) {
  if (isset($m['wp'])) {
    $wpAlt[$m['wp']] = $m['alt'] ?? NULL;
  }
}
$keyed = [];
foreach ($mediaJson as $m) {
  if (empty($m['key']) || empty($m['path'])) {
    continue;
  }
  $bundle = $m['bundle'] === 'video_file' ? 'video' : $m['bundle'];
  $file = import_file($repo . '/public/' . $m['path'], 'public://torrente/' . basename(dirname($m['path'])));
  if (!$file) {
    continue;
  }
  $keyed[$m['key']] = save_entity('media', "media:{$m['key']}", [
    'bundle' => $bundle,
    'langcode' => 'it',
    'name' => $m['name'],
    'uid' => 1,
    'status' => 1,
    $sourceField($bundle) => ['target_id' => $file->id()],
  ]);
}

$articles = read_json("$content/articles.json");
$thumbs = [];
foreach ($articles as $a) {
  $file = import_file("$mediaDir/thumbs/{$a['slug']}.jpg", 'public://torrente/thumbs');
  if (!$file) {
    continue;
  }
  $alt = ($a['image'] ?? NULL) && !empty($wpAlt[$a['image']]) ? $wpAlt[$a['image']] : 'Miniatura: ' . $a['title'];
  $thumbs[$a['slug']] = save_entity('media', "thumb:{$a['slug']}", [
    'bundle' => 'image',
    'langcode' => 'it',
    'name' => $a['title'],
    'uid' => 1,
    'status' => 1,
    $sourceField('image') => ['target_id' => $file->id(), 'alt' => mb_substr($alt, 0, 512)],
  ]);
}
say(count($keyed) + count($thumbs) . ' media');

// --- 9. Articoli e pagine ---------------------------------------------------

step('Articoli e pagine');
$easyIt = sections("$content/easy/it.html");
$nodes = [];
foreach ($articles as $a) {
  $created = (new DateTime($a['published_at'], new DateTimeZone('Europe/Rome')))->getTimestamp();
  $nodes['a:' . $a['slug']] = save_entity('node', "article:{$a['slug']}", [
    'type' => 'article',
    'langcode' => 'it',
    'title' => $a['title'],
    'uid' => 1,
    'status' => 1,
    'promote' => empty($a['sample']) ? 1 : 0,
    'created' => $created,
    'changed' => $created,
    'body' => ['value' => $a['body'], 'summary' => (string) $a['summary'], 'format' => text_format($a['body'])],
    'field_easy_body' => isset($easyIt[$a['slug']]) ? ['value' => $easyIt[$a['slug']], 'format' => 'basic_html'] : [],
    'field_byline' => $a['byline'] ?? NULL,
    'field_category' => array_map(fn ($s) => ['target_id' => $terms["category:$s"]->id()], $a['categories']),
    'field_tags' => array_map(fn ($s) => ['target_id' => $terms["tags:$s"]->id()], $a['tags']),
    'field_image' => isset($thumbs[$a['slug']]) ? ['target_id' => $thumbs[$a['slug']]->id()] : [],
    'field_document' => !empty($a['document']) && isset($keyed[$a['document']]) ? ['target_id' => $keyed[$a['document']]->id()] : [],
    'field_video' => $a['video_url'] ? ['uri' => $a['video_url']] : [],
    'field_source' => $a['source_url'] ? ['uri' => $a['source_url'], 'title' => (string) $a['source_name']] : [],
    'path' => ['alias' => "/articolo/{$a['slug']}", 'langcode' => 'it'],
  ]);
}
foreach (read_json("$content/pages.json") as $p) {
  $body = (string) file_get_contents("$content/pages/{$p['slug']}.html");
  $nodes['p:' . $p['slug']] = save_entity('node', "page:{$p['slug']}", [
    'type' => 'page',
    'langcode' => 'it',
    'title' => $p['title'],
    'uid' => 1,
    'status' => 1,
    'promote' => 0,
    'body' => ['value' => $body, 'summary' => (string) $p['summary'], 'format' => text_format($body)],
    'path' => ['alias' => $p['path'], 'langcode' => 'it'],
  ]);
}
say(count($articles) . ' articoli, ' . (count($nodes) - count($articles)) . ' pagine');

// --- 10. Traduzioni ---------------------------------------------------------

if ($withTranslations) {
  step('Traduzioni');
  $count = 0;
  foreach (glob("$content/translations/*.html") ?: [] as $file) {
    $laravel = basename($file, '.html');
    $langcode = $languages[$laravel] ?? NULL;
    if (!$langcode || $langcode === 'it') {
      continue;
    }
    $easy = sections("$content/easy/$laravel.html");
    preg_match_all('~<section id="([ap])-([a-z0-9-]+)">\s*<h1>(.*?)</h1>\s*<p class="summary">(.*?)</p>\s*<div class="body">(.*?)</div>\s*</section>~s', (string) file_get_contents($file), $found, PREG_SET_ORDER);
    foreach ($found as [, $kind, $slug, $title, $summary, $body]) {
      $node = $nodes["$kind:$slug"] ?? NULL;
      if (!$node) {
        continue;
      }
      $body = trim($body);
      $values = [
        'title' => mb_substr(plain($title), 0, 255),
        'body' => ['value' => $body, 'summary' => plain($summary), 'format' => text_format($body)],
        'status' => 1,
        'uid' => 1,
        'created' => $node->getCreatedTime(),
        'changed' => $node->getChangedTime(),
        'path' => ['alias' => $node->get('path')->alias, 'langcode' => $langcode],
        'content_translation_source' => 'it',
        'content_translation_outdated' => 0,
      ];
      if ($kind === 'a') {
        $values['field_easy_body'] = isset($easy[$slug]) ? ['value' => $easy[$slug], 'format' => 'basic_html'] : [];
      }
      $translation = $node->hasTranslation($langcode) ? $node->getTranslation($langcode) : $node->addTranslation($langcode);
      foreach ($values as $field => $value) {
        if ($translation->hasField($field)) {
          $translation->set($field, $value);
        }
      }
      $count++;
    }
  }
  foreach ($nodes as $node) {
    $node->save();
  }
  say("$count traduzioni (12 lingue in tutto, compreso l'italiano)");
}

// --- 11. Menu e prima pagina ------------------------------------------------

step('Menu e prima pagina');
$links = [];
foreach (read_json("$content/categories.json") as $i => $c) {
  $links[] = [$c['name'], "internal:/categoria/{$c['slug']}", $i];
}
$links[] = ['Chi siamo', 'internal:/giornale/chi-siamo', 50];
foreach ($links as [$title, $uri, $weight]) {
  save_entity('menu_link_content', 'menu:' . $uri, [
    'title' => $title,
    'link' => ['uri' => $uri],
    'menu_name' => 'main',
    'weight' => $weight,
    'expanded' => FALSE,
    'langcode' => 'it',
  ]);
}
$view = \Drupal::entityTypeManager()->getStorage('view')->load('promoted_content') ?: \Drupal::entityTypeManager()->getStorage('view')->load('frontpage');
if ($view) {
  if (!$view->status()) {
    $view->enable()->save();
  }
  \Drupal::configFactory()->getEditable('system.site')->set('page.front', '/node')->save();
  say('Prima pagina: elenco degli articoli più recenti');
}
foreach (['anonymous', 'authenticated'] as $role) {
  user_role_grant_permissions($role, ['access content', 'view media']);
}
\Drupal::configFactory()->getEditable('system.site')->set('name', 'Il Torrente')->set('slogan', 'Parma e Reggio Emilia')->save();
// Ora italiana e date nel formato 02/12/2026 - 09:12.
\Drupal::configFactory()->getEditable('system.date')->set('timezone.default', 'Europe/Rome')->set('country.default', 'IT')->save();
\Drupal::entityTypeManager()->getStorage('date_format')->load('medium')?->setPattern('d/m/Y - H:i')->save();

// --- 12. Tema ---------------------------------------------------------------

if ($withTheme) {
  step('Tema Il Torrente');
  array_map('say', $copied);
  $old = \Drupal::config('system.theme')->get('default');
  if (!\Drupal::service('theme_handler')->themeExists('il_torrente')) {
    \Drupal::service('theme_installer')->install(['il_torrente']);
  }
  if ($old !== 'il_torrente') {
    \Drupal::configFactory()->getEditable('system.theme')->set('default', 'il_torrente')->save();
    say("Tema attivo: Il Torrente (prima era $old; per tornare indietro: Aspetto → $old → Imposta come predefinito)");
  }
  if ($withTranslations && !\Drupal::entityTypeManager()->getStorage('block')->load('il_torrente_lingue')) {
    \Drupal::entityTypeManager()->getStorage('block')->create([
      'id' => 'il_torrente_lingue',
      'theme' => 'il_torrente',
      'region' => 'header',
      'plugin' => 'language_block:language_interface',
      'settings' => ['id' => 'language_block:language_interface', 'label' => 'Lingua', 'label_display' => '0', 'provider' => 'language'],
      'weight' => 0,
    ])->save();
    say('Aggiunto il selettore della lingua in testata');
  }

  step('Struttura da portale');
  if (!\Drupal::moduleHandler()->moduleExists('torrente_portale')) {
    \Drupal::service('module_installer')->install(['torrente_portale']);
    say('Attivato il modulo Il Torrente: portale');
  }
  $blocks = \Drupal::entityTypeManager()->getStorage('block');
  $place = [
    // id => [plugin, regione, peso, visibilità]
    'il_torrente_ultimora' => ['torrente_ultimora', 'ticker', 0, []],
    'il_torrente_ultime_notizie' => ['torrente_ultime_notizie', 'sidebar', 0, [
      'request_path' => ['id' => 'request_path', 'pages' => "<front>\n/home\n/user/*\n/node/*/edit", 'negate' => TRUE],
    ]],
    'il_torrente_correlati' => ['torrente_correlati', 'content', 20, []],
  ];
  foreach ($place as $id => [$plugin, $region, $weight, $visibility]) {
    if (!$blocks->load($id)) {
      $blocks->create([
        'id' => $id, 'theme' => 'il_torrente', 'region' => $region, 'plugin' => $plugin, 'weight' => $weight,
        'settings' => ['id' => $plugin, 'label' => '', 'label_display' => '0', 'provider' => 'torrente_portale'],
        'visibility' => $visibility,
      ])->save();
    }
  }
  // In home il titolo della pagina non serve: c'è la notizia in evidenza.
  $title = $blocks->load('il_torrente_title');
  if ($title && !$title->getVisibility()) {
    $title->setVisibilityConfig('request_path', ['id' => 'request_path', 'pages' => "<front>\n/home", 'negate' => TRUE])->save();
  }
  \Drupal::configFactory()->getEditable('system.site')->set('page.front', '/home')->save();
  say("Prima pagina a blocchi: in evidenza, ultime notizie, video, sezioni, hashtag");
  say("Barra ultim'ora sotto il menu, ultime notizie nella barra laterale, articoli correlati");
}

drupal_flush_all_caches();
step('Fatto');
say('Apri il sito con: ddev launch');
exit(0);

// --- Funzioni di servizio ---------------------------------------------------

function say(string $text): void {
  echo "   $text\n";
}

function step(string $text): void {
  echo "\n== $text\n";
}

function fail(string $text): never {
  fwrite(STDERR, "\nERRORE: $text\n");
  exit(1);
}

function read_json(string $file): array {
  return json_decode((string) file_get_contents($file), TRUE, 512, JSON_THROW_ON_ERROR);
}

function plain(string $html): string {
  return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/**
 * Sezioni <section id="a-slug"> di un file HTML (testi facili da leggere).
 */
function sections(string $file): array {
  if (!is_file($file)) {
    return [];
  }
  preg_match_all('~<section id="a-([a-z0-9-]+)">(.*?)</section>~s', (string) file_get_contents($file), $m, PREG_SET_ORDER);
  $out = [];
  foreach ($m as $s) {
    $out[$s[1]] = trim($s[2]);
  }
  return $out;
}

/**
 * Basic HTML quando basta, Il Torrente HTML per tabelle e altri tag che Basic HTML toglierebbe.
 *
 * Mai Full HTML: non filtra nulla, quindi un testo con <script> o onclick= finirebbe
 * così com'è nella pagina.
 */
function text_format(string $html): string {
  return preg_match('~<(table|small|hr|figure)\b~i', $html) ? 'torrente_html' : 'basic_html';
}

/**
 * Avviso se questa versione di Drupal ha falle di sicurezza note e già sfruttate.
 *
 * SA-CORE-2026-017 (esecuzione di codice) e SA-CORE-2026-019 (accesso
 * all'installer, sfruttata attivamente): corrette in 10.6.23, 11.3.23, 11.4.14
 * e 12.0.0-rc1. Le versioni più vecchie di 10.6 e 11.3 non ricevono più correzioni.
 */
function core_security_warning(string $version): ?string {
  $fixed = ['10.6' => '10.6.23', '11.3' => '11.3.23', '11.4' => '11.4.14', '12.0' => '12.0.0-rc1'];
  $branch = implode('.', array_slice(explode('.', $version), 0, 2));
  if (isset($fixed[$branch])) {
    if (version_compare($version, $fixed[$branch], '>=')) {
      return NULL;
    }
    return "Drupal $version ha falle gravi già sfruttate dagli attacchi (SA-CORE-2026-017 e 019). Aggiorna ad almeno {$fixed[$branch]} con: ddev composer update 'drupal/core*' -W, poi apri /update.php nel browser.";
  }
  if (version_compare($version, '11.5', '>=')) {
    // 11.5 e 12.1 o successive sono uscite dopo le correzioni.
    return NULL;
  }
  return "Drupal $version non riceve più aggiornamenti di sicurezza. Passa a Drupal 11.4 o 12.";
}

/**
 * UUID fisso, ricavato dal nome del contenuto: rende l'importazione ripetibile.
 */
function fixed_uuid(string $key): string {
  $h = sha1('il-torrente:' . $key);
  return sprintf('%s-%s-5%s-%x%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 13, 3), (hexdec($h[16]) & 0x3) | 0x8, substr($h, 17, 3), substr($h, 20, 12));
}

/**
 * Crea o aggiorna l'entità con UUID fisso.
 */
function save_entity(string $type, string $key, array $values): EntityInterface {
  $uuid = fixed_uuid($key);
  $entity = \Drupal::service('entity.repository')->loadEntityByUuid($type, $uuid);
  if (!$entity) {
    $entity = \Drupal::entityTypeManager()->getStorage($type)->create(['uuid' => $uuid] + $values);
  }
  else {
    foreach ($values as $field => $value) {
      if (in_array($field, ['vid', 'type', 'bundle'], TRUE)) {
        continue;
      }
      $entity->set($field, $value);
    }
  }
  $entity->save();
  return $entity;
}

/**
 * Copia un file nella cartella pubblica di Drupal e lo registra.
 */
function import_file(string $path, string $directory): ?File {
  if (!is_file($path)) {
    say('Manca il file ' . $path . ': lo salto');
    return NULL;
  }
  $fs = \Drupal::service('file_system');
  $fs->prepareDirectory($directory, FileSystemInterface::CREATE_DIRECTORY | FileSystemInterface::MODIFY_PERMISSIONS);
  $uri = $directory . '/' . basename($path);
  if (!is_file($uri) || md5_file($uri) !== md5_file($path)) {
    $fs->copy($path, $uri, FileExists::Replace);
  }
  $files = \Drupal::entityTypeManager()->getStorage('file')->loadByProperties(['uri' => $uri]);
  $file = $files ? reset($files) : File::create(['uri' => $uri, 'uid' => 1]);
  $file->setFilename(basename($path));
  $file->setPermanent();
  $file->save();
  return $file;
}

function apply_recipe(string $name): void {
  RecipeRunner::processRecipe(Recipe::createFromDirectory(DRUPAL_ROOT . '/core/recipes/' . $name));
}

/**
 * Copia tema o modulo in Drupal. Aggiorna una copia fatta in precedenza da questo
 * script, ma non tocca una copia modificata a mano.
 */
function install_copy(string $source, string $dest, array $knownHashes = []): string {
  $name = basename($dest);
  $marker = $dest . '/.torrente-copia';
  $new = dir_hash($source);
  if (is_dir($dest)) {
    $current = dir_hash($dest);
    if ($current === $new) {
      return "$name già aggiornato";
    }
    $previous = is_file($marker) ? trim((string) file_get_contents($marker)) : NULL;
    if ($current !== $previous && !in_array($current, $knownHashes, TRUE)) {
      return "$name: la copia in Drupal è stata modificata a mano, la lascio com'è.";
    }
    remove_dir($dest);
  }
  copy_dir($source, $dest);
  file_put_contents($marker, $new);
  return "$name copiato in " . basename(dirname(dirname($dest))) . '/' . basename(dirname($dest)) . "/$name";
}

function remove_dir(string $dir): void {
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $item) {
    $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
  }
  rmdir($dir);
}

function copy_dir(string $from, string $to): void {
  @mkdir($to, 0775, TRUE);
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $item) {
    $target = $to . '/' . substr($item->getPathname(), strlen($from) + 1);
    $item->isDir() ? @mkdir($target, 0775, TRUE) : copy($item->getPathname(), $target);
  }
}

function dir_hash(string $dir): string {
  $hashes = [];
  foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $item) {
    $relative = substr($item->getPathname(), strlen($dir));
    if ($relative === '/.torrente-copia') {
      continue;
    }
    $hashes[$relative] = md5_file($item->getPathname());
  }
  ksort($hashes);
  return md5(serialize($hashes));
}

<?php

/**
 * Prepara un sito Drupal 11 (profilo/recipe "standard" + recipe article_tags,
 * article_comment, page_content_type, image/document media) per l'importazione
 * de Il Torrente: vocabolario "category" e campi dell'articolo.
 *
 * Uso:  vendor/bin/drush php:script /percorso/drupal/prepara-campi.php
 * Si può rilanciare: salta ciò che esiste già.
 */

use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\taxonomy\Entity\Vocabulary;

if (! Vocabulary::load('category')) {
    Vocabulary::create(['vid' => 'category', 'name' => 'Sezioni', 'description' => 'Sezioni del giornale'])->save();
    echo "Creato il vocabolario Sezioni (category)\n";
}

// Il campo field_image delle recipe core è un campo immagine; Il Torrente usa un riferimento a Media.
$existing = FieldStorageConfig::loadByName('node', 'field_image');
if ($existing && $existing->getType() !== 'entity_reference') {
    $existing->delete();
    field_purge_batch(100);
    echo "Rimosso il vecchio campo immagine field_image\n";
}

$fields = [
    'field_category' => ['entity_reference', 'Sezione', ['target_type' => 'taxonomy_term'], ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['category' => 'category']]], -1, 'entity_reference_label', 'options_select'],
    'field_tags' => ['entity_reference', 'Hashtag', ['target_type' => 'taxonomy_term'], ['handler' => 'default:taxonomy_term', 'handler_settings' => ['target_bundles' => ['tags' => 'tags'], 'auto_create' => true]], -1, 'entity_reference_label', 'entity_reference_autocomplete_tags'],
    'field_image' => ['entity_reference', 'Immagine', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['image' => 'image']]], 1, 'entity_reference_entity_view', 'media_library_widget'],
    'field_document' => ['entity_reference', 'Documento PDF', ['target_type' => 'media'], ['handler' => 'default:media', 'handler_settings' => ['target_bundles' => ['document' => 'document']]], 1, 'entity_reference_entity_view', 'media_library_widget'],
    'field_video' => ['link', 'Video', [], ['link_type' => 16, 'title' => 0], 1, 'link', 'link_default'],
    'field_source' => ['link', 'Fonte', [], ['link_type' => 16, 'title' => 1], 1, 'link', 'link_default'],
    'field_byline' => ['string', 'Firma', [], [], 1, 'string', 'string_textfield'],
];

$form = \Drupal::service('entity_display.repository')->getFormDisplay('node', 'article');
$view = \Drupal::service('entity_display.repository')->getViewDisplay('node', 'article');
$weight = 10;

foreach ($fields as $name => [$type, $label, $storageSettings, $fieldSettings, $cardinality, $formatter, $widget]) {
    if (! FieldStorageConfig::loadByName('node', $name)) {
        FieldStorageConfig::create(['field_name' => $name, 'entity_type' => 'node', 'type' => $type, 'cardinality' => $cardinality, 'settings' => $storageSettings])->save();
    }
    if (! FieldConfig::loadByName('node', 'article', $name)) {
        FieldConfig::create(['field_name' => $name, 'entity_type' => 'node', 'bundle' => 'article', 'label' => $label, 'settings' => $fieldSettings])->save();
        echo "Creato il campo $label ($name)\n";
    }
    $form->setComponent($name, ['type' => $widget, 'weight' => $weight]);
    $view->setComponent($name, ['type' => $formatter, 'weight' => $weight, 'label' => 'hidden']);
    $weight++;
}
$form->save();
$view->save();
echo "Campi dell'articolo pronti\n";

<?php

namespace Drupal\torrente_portale;

use Drupal\Core\Url;
use Drupal\image\Entity\ImageStyle;
use Drupal\node\NodeInterface;

/**
 * Ricerca degli articoli e preparazione delle "voci" mostrate da home e blocchi.
 */
final class Portale {

  /**
   * Articoli pubblicati, dal più recente.
   *
   * @param int $limit
   *   Quanti.
   * @param array $options
   *   - category: id del termine sezione
   *   - exclude: id dei nodi da saltare
   *   - promoted: solo quelli in prima pagina, con i "fissati in alto" prima.
   *
   * @return \Drupal\node\NodeInterface[]
   *   Già nella lingua della pagina.
   */
  public static function articles(int $limit, array $options = []): array {
    $query = \Drupal::entityQuery('node')
      ->accessCheck(TRUE)
      ->condition('type', 'article')
      ->condition('status', 1)
      ->condition('default_langcode', 1)
      ->range(0, $limit);
    if (!empty($options['category'])) {
      $query->condition('field_category', $options['category']);
    }
    if (!empty($options['exclude'])) {
      $query->condition('nid', $options['exclude'], 'NOT IN');
    }
    if (!empty($options['promoted'])) {
      $query->condition('promote', 1)->sort('sticky', 'DESC');
    }
    $query->sort('created', 'DESC')->sort('nid', 'DESC');
    $nodes = \Drupal::entityTypeManager()->getStorage('node')->loadMultiple($query->execute());
    $repository = \Drupal::service('entity.repository');
    // Una traduzione non ancora pubblicata non si mostra: al suo posto l'originale.
    return array_values(array_map(function (NodeInterface $node) use ($repository) {
      $translation = $repository->getTranslationFromContext($node);
      return $translation->isPublished() && $translation->access('view') ? $translation : $node;
    }, $nodes));
  }

  /**
   * Una voce (immagine, sezione, titolo, data, sommario) per i template.
   */
  public static function item(NodeInterface $node, string $variant = 'card'): array {
    $image = NULL;
    $alt = '';
    $media = $node->hasField('field_image') ? $node->get('field_image')->entity : NULL;
    if ($media && $media->hasField('field_media_image') && ($file = $media->get('field_media_image')->entity)) {
      $uri = $file->getFileUri();
      $style = $variant === 'hero' ? NULL : ImageStyle::load('large');
      $image = $style ? $style->buildUrl($uri) : \Drupal::service('file_url_generator')->generateString($uri);
      $alt = (string) $media->get('field_media_image')->alt;
    }
    $section = NULL;
    $term = $node->hasField('field_category') ? $node->get('field_category')->entity : NULL;
    if ($term) {
      $term = \Drupal::service('entity.repository')->getTranslationFromContext($term);
      $section = ['label' => $term->label(), 'url' => $term->toUrl()->toString()];
    }
    $summary = $node->hasField('body') ? trim((string) $node->get('body')->summary) : '';
    return [
      '#theme' => 'torrente_voce',
      '#variant' => $variant,
      '#url' => $node->toUrl()->toString(),
      '#title' => $node->label(),
      '#summary' => $summary,
      '#image' => $image,
      '#alt' => $alt,
      '#section' => $section,
      '#date' => \Drupal::service('date.formatter')->format($node->getCreatedTime(), 'custom', 'd/m/Y H:i'),
      '#time' => \Drupal::service('date.formatter')->format($node->getCreatedTime(), 'custom', 'H:i'),
      '#iso' => date('c', $node->getCreatedTime()),
      '#video' => $node->hasField('field_video') && !$node->get('field_video')->isEmpty(),
    ];
  }

  /**
   * Metadati di cache comuni: cambia con articoli, sezioni e lingua.
   */
  public static function cache(array $contexts = []): array {
    return [
      'tags' => ['node_list', 'taxonomy_term_list', 'media_list'],
      'contexts' => array_merge(['languages:language_content', 'user.permissions'], $contexts),
    ];
  }

  /**
   * Indirizzo dell'elenco completo delle notizie.
   */
  public static function allNewsUrl(): string {
    return Url::fromUserInput('/node')->toString();
  }

}

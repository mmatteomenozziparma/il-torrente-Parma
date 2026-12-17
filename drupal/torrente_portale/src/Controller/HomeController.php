<?php

namespace Drupal\torrente_portale\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\torrente_portale\Portale;

/**
 * Home da portale: in evidenza, ultime notizie con barra laterale, poi le sezioni.
 */
final class HomeController extends ControllerBase {

  public function build(): array {
    $used = [];

    // In evidenza: la notizia principale e quattro accanto.
    $top = Portale::articles(5, ['promoted' => TRUE]);
    $used = array_map(fn ($n) => $n->id(), $top);
    $hero = $top ? Portale::item(array_shift($top), 'hero') : NULL;
    $beside = array_map(fn ($n) => Portale::item($n, 'compact'), $top);

    // Ultime notizie: il flusso cronologico, senza ripetere quelle in evidenza.
    $latest = array_map(fn ($n) => Portale::item($n, 'row'), Portale::articles(10, ['exclude' => $used]));

    // Sezioni, con le quattro notizie più recenti di ciascuna.
    $sections = [];
    $storage = $this->entityTypeManager()->getStorage('taxonomy_term');
    $tids = $storage->getQuery()->accessCheck(TRUE)->condition('vid', 'category')->condition('status', 1)->sort('weight')->sort('name')->execute();
    $counts = [];
    foreach ($storage->loadMultiple($tids) as $term) {
      $term = \Drupal::service('entity.repository')->getTranslationFromContext($term);
      $nodes = Portale::articles(4, ['category' => $term->id()]);
      $counts[] = ['label' => $term->label(), 'url' => $term->toUrl()->toString(), 'count' => $this->countArticles((int) $term->id())];
      if ($nodes) {
        $sections[] = [
          'label' => $term->label(),
          'url' => $term->toUrl()->toString(),
          'description' => trim(strip_tags((string) $term->getDescription())),
          'items' => array_map(fn ($n) => Portale::item($n, 'card'), $nodes),
        ];
      }
    }

    // Video: gli articoli con un video.
    $video = [];
    foreach (Portale::articles(30) as $node) {
      if ($node->hasField('field_video') && !$node->get('field_video')->isEmpty()) {
        $video[] = Portale::item($node, 'compact');
      }
      if (count($video) === 3) {
        break;
      }
    }

    // Hashtag.
    $tags = [];
    $tagIds = $storage->getQuery()->accessCheck(TRUE)->condition('vid', 'tags')->condition('status', 1)->sort('name')->execute();
    foreach ($storage->loadMultiple($tagIds) as $tag) {
      $tag = \Drupal::service('entity.repository')->getTranslationFromContext($tag);
      $tags[] = ['label' => $tag->label(), 'url' => $tag->toUrl()->toString()];
    }

    return [
      '#theme' => 'torrente_home',
      '#hero' => $hero,
      '#beside' => $beside,
      '#latest' => $latest,
      '#all_url' => Portale::allNewsUrl(),
      '#sections' => $sections,
      '#counts' => $counts,
      '#video' => $video,
      '#tags' => $tags,
      '#cache' => Portale::cache(),
    ];
  }

  private function countArticles(int $tid): int {
    return (int) $this->entityTypeManager()->getStorage('node')->getQuery()->accessCheck(TRUE)
      ->condition('type', 'article')->condition('status', 1)->condition('default_langcode', 1)
      ->condition('field_category', $tid)->count()->execute();
  }

}

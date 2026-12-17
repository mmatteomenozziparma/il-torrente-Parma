<?php

namespace Drupal\torrente_portale\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\NodeInterface;
use Drupal\torrente_portale\Portale;

/**
 * Sotto l'articolo: altre notizie della stessa sezione.
 */
#[Block(id: 'torrente_correlati', admin_label: new TranslatableMarkup('Il Torrente: potrebbe interessarti'))]
final class CorrelatiBlock extends BlockBase {

  public function build(): array {
    $node = \Drupal::routeMatch()->getParameter('node');
    if (!$node instanceof NodeInterface || $node->bundle() !== 'article' || $node->get('field_category')->isEmpty()) {
      return [];
    }
    $items = Portale::articles(3, ['category' => $node->get('field_category')->target_id, 'exclude' => [$node->id()]]);
    if (!$items) {
      return [];
    }
    return [
      '#theme' => 'torrente_elenco',
      '#heading' => $this->t('Potrebbe interessarti'),
      '#items' => array_map(fn ($n) => Portale::item($n, 'card'), $items),
      '#modifier' => 'cards',
    ];
  }

  public function getCacheTags(): array {
    return array_merge(parent::getCacheTags(), Portale::cache()['tags']);
  }

  public function getCacheContexts(): array {
    return array_merge(parent::getCacheContexts(), Portale::cache(['route'])['contexts']);
  }

}

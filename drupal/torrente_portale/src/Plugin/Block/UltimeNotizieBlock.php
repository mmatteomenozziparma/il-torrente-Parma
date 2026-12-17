<?php

namespace Drupal\torrente_portale\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\NodeInterface;
use Drupal\torrente_portale\Portale;

/**
 * Barra laterale: le ultime notizie, senza quella che si sta leggendo.
 */
#[Block(id: 'torrente_ultime_notizie', admin_label: new TranslatableMarkup('Il Torrente: ultime notizie'))]
final class UltimeNotizieBlock extends BlockBase {

  public function build(): array {
    $node = \Drupal::routeMatch()->getParameter('node');
    $exclude = $node instanceof NodeInterface ? [$node->id()] : [];
    return [
      '#theme' => 'torrente_elenco',
      '#heading' => $this->t('Ultime notizie'),
      '#items' => array_map(fn ($n) => Portale::item($n, 'list'), Portale::articles(6, ['exclude' => $exclude])),
      '#more_url' => Portale::allNewsUrl(),
      '#more_label' => $this->t('Tutte le notizie'),
    ];
  }

  public function getCacheTags(): array {
    return array_merge(parent::getCacheTags(), Portale::cache()['tags']);
  }

  public function getCacheContexts(): array {
    return array_merge(parent::getCacheContexts(), Portale::cache(['route'])['contexts']);
  }

}

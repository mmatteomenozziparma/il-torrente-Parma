<?php

namespace Drupal\torrente_portale\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\torrente_portale\Portale;

/**
 * Barra "Ultim'ora" sotto la testata con i titoli più recenti.
 */
#[Block(id: 'torrente_ultimora', admin_label: new TranslatableMarkup("Il Torrente: ultim'ora"))]
final class UltimoraBlock extends BlockBase {

  public function build(): array {
    return [
      '#theme' => 'torrente_elenco',
      '#heading' => $this->t("Ultim'ora"),
      '#items' => array_map(fn ($n) => Portale::item($n, 'ticker'), Portale::articles(6)),
      '#modifier' => 'ticker',
    ];
  }

  public function getCacheTags(): array {
    return array_merge(parent::getCacheTags(), Portale::cache()['tags']);
  }

  public function getCacheContexts(): array {
    return array_merge(parent::getCacheContexts(), Portale::cache()['contexts']);
  }

}

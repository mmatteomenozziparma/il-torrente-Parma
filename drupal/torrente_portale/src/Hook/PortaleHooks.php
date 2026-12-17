<?php

namespace Drupal\torrente_portale\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Template del modulo.
 */
final class PortaleHooks {

  #[Hook('theme')]
  public function theme(): array {
    return [
      'torrente_voce' => [
        'variables' => [
          'variant' => 'card', 'url' => NULL, 'title' => NULL, 'summary' => NULL, 'image' => NULL, 'alt' => '',
          'section' => NULL, 'date' => NULL, 'time' => NULL, 'iso' => NULL, 'video' => FALSE,
        ],
      ],
      'torrente_home' => [
        'variables' => [
          'hero' => NULL, 'beside' => [], 'latest' => [], 'all_url' => NULL, 'sections' => [],
          'counts' => [], 'video' => [], 'tags' => [],
        ],
      ],
      'torrente_elenco' => [
        'variables' => ['heading' => NULL, 'items' => [], 'more_url' => NULL, 'more_label' => NULL, 'modifier' => 'list'],
      ],
    ];
  }

}

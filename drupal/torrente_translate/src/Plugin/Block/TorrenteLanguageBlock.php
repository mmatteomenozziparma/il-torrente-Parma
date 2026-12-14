<?php

namespace Drupal\torrente_translate\Plugin\Block;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Site\Settings;
use Drupal\node\NodeInterface;

/**
 * Language selector for approved public translation proxy origins.
 *
 * @Block(
 *   id = "torrente_language_selector",
 *   admin_label = @Translation("Il Torrente: lingua automatica")
 * )
 */
final class TorrenteLanguageBlock extends BlockBase {

  protected function blockAccess(AccountInterface $account) {
    $route = \Drupal::routeMatch();
    $node = $route->getParameter('node');
    $settings = Settings::get('torrente_translation', []);
    $allowed = FALSE;
    if (!empty($settings['approved']) && $account->isAnonymous()) {
      if ($route->getRouteName() === 'entity.node.canonical' && $node instanceof NodeInterface) {
        $allowed = $node->isPublished() && in_array($node->bundle(), ['article', 'page'], TRUE) && $node->access('view', $account);
      }
      elseif (\Drupal::service('path.matcher')->isFrontPage()) {
        $allowed = TRUE;
      }
    }
    // Explicit, reviewed public path allowlist, not a blanket proxy authorization.
    $path = \Drupal::service('path.current')->getPath();
    $alias = \Drupal::service('path_alias.manager')->getAliasByPath($path);
    $paths = $settings['public_paths'] ?? [];
    $allowed = $allowed && is_array($paths) && in_array($alias, $paths, TRUE);
    return AccessResult::allowedIf($allowed)->addCacheContexts(['route', 'url.path', 'user.roles:authenticated'])->setCacheMaxAge(0);
  }

  public function build() {
    $settings = Settings::get('torrente_translation', []);
    $origins = $settings['origins'] ?? [];
    $labels = ['it' => 'Italiano', 'en' => 'English', 'fr' => 'Français', 'de' => 'Deutsch', 'es' => 'Español', 'pt' => 'Português', 'ar' => 'العربية', 'zh' => '中文'];
    $path = \Drupal::service('path_alias.manager')->getAliasByPath(\Drupal::service('path.current')->getPath());
    $options = [];
    // Only fixed HTTPS origins with no credentials, query, path, or fragment.
    foreach ($labels as $lang => $label) {
      $origin = $origins[$lang] ?? '';
      if (!is_string($origin) || !preg_match('~^https://[a-zA-Z0-9.-]+$~D', $origin)) {
        continue;
      }
      if (!str_starts_with($path, '/') || str_starts_with($path, '//')) {
        continue;
      }
      $options[$origin . $path] = $label;
    }
    if (!isset($origins['it']) || !array_key_exists($origins['it'] . $path, $options) || count($options) < 2) {
      return [];
    }
    return [
      '#type' => 'container',
      '#attributes' => ['class' => ['notranslate'], 'translate' => 'no'],
      'language' => [
        '#type' => 'select',
        '#title' => $this->t('Lingua del sito'),
        '#options' => $options,
        '#default_value' => $origins['it'] . $path,
        '#attributes' => ['data-torrente-language' => 'true', 'translate' => 'no'],
        '#description' => $this->t('La lingua scelta apre la versione tradotta automaticamente delle pagine pubbliche. L’originale è in italiano.'),
      ],
      '#attached' => ['library' => ['torrente_translate/selector']],
      '#cache' => ['max-age' => 0],
    ];
  }
}

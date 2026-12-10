<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Filtro HTML equivalente al formato "basic_html" di Drupal:
 * solo tag di testo, link http/https/mailto, immagini https. Niente script,
 * stili inline, iframe o gestori di eventi.
 */
class HtmlSanitizer
{
    private static ?SymfonySanitizer $instance = null;

    public static function clean(string $html): string
    {
        self::$instance ??= new SymfonySanitizer(
            (new HtmlSanitizerConfig)
                ->allowElement('p', ['class'])
                ->allowElement('br')
                ->allowElement('strong')->allowElement('b')
                ->allowElement('em')->allowElement('i')
                ->allowElement('u')->allowElement('s')
                ->allowElement('small')
                ->allowElement('sup')->allowElement('sub')
                ->allowElement('h2', ['id'])->allowElement('h3', ['id'])->allowElement('h4', ['id'])
                ->allowElement('ul')->allowElement('ol')->allowElement('li')
                ->allowElement('blockquote')->allowElement('cite')
                ->allowElement('hr')
                ->allowElement('figure')->allowElement('figcaption')
                ->allowElement('table')->allowElement('thead')->allowElement('tbody')
                ->allowElement('tr')->allowElement('th')->allowElement('td')
                ->allowElement('a', ['href', 'title'])
                ->allowElement('img', ['src', 'alt', 'width', 'height'])
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowRelativeLinks()
                ->allowMediaSchemes(['https'])
                ->allowRelativeMedias()
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->withMaxInputLength(500_000)
        );

        return self::$instance->sanitize($html);
    }
}

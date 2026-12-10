<?php

namespace App\Support\Translation;

use App\Models\Node;

/**
 * Fa sì che i nodi mostrati siano nella lingua scelta dal menu: usa le traduzioni già
 * salvate e, se è configurata la chiave DeepL, traduce al volo quelle che mancano
 * (al massimo qualche nodo per richiesta, il resto alle visite successive).
 */
class Localizer
{
    public function __construct(private NodeTranslator $translator) {}

    /** @param  iterable<Node>|Node  $nodes */
    public function ensure(iterable|Node $nodes, ?int $limit = null): void
    {
        $locale = app()->getLocale();
        $nodes = $nodes instanceof Node ? collect([$nodes]) : collect($nodes);
        $nodes = $nodes->filter(fn ($n) => $n instanceof Node && $n->translation_of === null && $n->getAttributes()['langcode'] !== $locale);
        if ($nodes->isEmpty() || ! array_key_exists($locale, config('torrente.locales'))) {
            return;
        }

        $budget = DeepL::enabled() ? ($limit ?? (int) config('torrente.deepl.per_request', 3)) : 0;
        foreach ($nodes as $node) {
            if ($budget > 0 && $this->translator->needsTranslation($node, $locale)) {
                $budget--;
                $this->translator->translate($node, $locale);
                $node->unsetRelation('translations');
            }
            if (! $node->relationLoaded('translations')) {
                $node->setRelation('translations', $node->translations()->where('langcode', $locale)->where('status', true)->get());
            }
        }
    }
}

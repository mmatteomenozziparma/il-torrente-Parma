<?php

namespace App\Support\Translation;

use App\Models\Node;

/**
 * Crea o aggiorna la traduzione automatica di un articolo o di una pagina.
 * Le traduzioni fatte a mano (translated_by null) non vengono mai sovrascritte.
 */
class NodeTranslator
{
    public function __construct(private DeepL $deepl) {}

    /** @return list<string> lingue del sito, diverse da quella dell'originale, che DeepL sa tradurre */
    public static function targetLocales(Node $source): array
    {
        return array_values(array_filter(
            array_diff(array_keys(config('torrente.locales')), [$source->getAttributes()['langcode'] ?? 'it']),
            fn (string $locale) => DeepL::supports($locale),
        ));
    }

    public function needsTranslation(Node $source, string $locale): bool
    {
        if (! DeepL::supports($locale)) {
            return false;
        }
        $existing = $this->existing($source, $locale);

        return ! $existing || ($existing->translated_by !== null && $existing->source_hash !== $source->sourceHash());
    }

    public function translate(Node $source, string $locale): ?Node
    {
        if ($source->translation_of !== null || ! in_array($locale, self::targetLocales($source), true)) {
            return null;
        }
        $existing = $this->existing($source, $locale);
        if ($existing && ($existing->translated_by === null || $existing->source_hash === $source->sourceHash())) {
            return $existing;
        }

        $raw = $source->getAttributes();
        $fields = array_values(array_filter(Node::TRANSLATABLE, fn ($f) => filled($raw[$f] ?? null)));
        $texts = array_map(fn ($f) => (string) $raw[$f], $fields);
        $translated = $this->deepl->translate($texts, $locale, (string) $raw['langcode']);
        if ($translated === null) {
            return $existing;
        }

        $translation = $existing ?? new Node;
        $translation->forceFill(array_combine($fields, $translated) + array_fill_keys(Node::TRANSLATABLE, null) + [
            'type' => $raw['type'],
            'langcode' => $locale,
            'translation_of' => $source->getKey(),
            'translated_by' => 'deepl',
            'source_hash' => $source->sourceHash(),
            'slug' => $raw['slug'],
            'body_format' => $raw['body_format'] ?? 'basic_html',
            'status' => (bool) $raw['status'],
            'comment_status' => 'closed',
            'published_at' => $source->published_at,
        ])->save();

        return $translation;
    }

    /** @return array<string,bool> lingua => tradotta */
    public function translateAll(Node $source): array
    {
        $done = [];
        foreach (self::targetLocales($source) as $locale) {
            $done[$locale] = $this->translate($source, $locale) !== null;
        }

        return $done;
    }

    private function existing(Node $source, string $locale): ?Node
    {
        return Node::where('translation_of', $source->getKey())->where('langcode', $locale)->first();
    }
}

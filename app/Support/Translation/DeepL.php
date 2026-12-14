<?php

namespace App\Support\Translation;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Client minimo per le API di DeepL (piano Free o Pro, riconosciuto dalla chiave).
 * Traduce HTML mantenendo i tag; restituisce null se la chiave manca o la chiamata fallisce.
 */
class DeepL
{
    /** Codici della lingua di arrivo per DeepL a partire dalle lingue del sito. */
    private const TARGETS = ['en' => 'EN-GB', 'fr' => 'FR', 'de' => 'DE', 'es' => 'ES', 'zh' => 'ZH-HANS', 'ja' => 'JA', 'ar' => 'AR', 'ro' => 'RO', 'it' => 'IT'];

    /** Albanese e serbo non sono tra le lingue di DeepL: per loro restano le traduzioni già pronte. */
    public static function supports(string $locale): bool
    {
        return isset(self::TARGETS[$locale]);
    }

    public static function enabled(): bool
    {
        return filled(config('torrente.deepl.key'));
    }

    /**
     * @param  list<string>  $texts
     * @return list<string>|null
     */
    public function translate(array $texts, string $targetLocale, string $sourceLocale = 'it'): ?array
    {
        $key = (string) config('torrente.deepl.key');
        $target = self::TARGETS[$targetLocale] ?? null;
        if ($key === '' || $target === null || $texts === []) {
            return null;
        }

        // Le chiavi del piano Free finiscono con ":fx" e usano un altro indirizzo.
        $endpoint = str_ends_with($key, ':fx') ? 'https://api-free.deepl.com/v2/translate' : 'https://api.deepl.com/v2/translate';

        // Nomi propri e sigle da non tradurre (es. "Lavagetto", "Street Tutor"): li racchiudiamo
        // in un tag che DeepL lascia intatto e poi lo togliamo.
        $keep = array_filter((array) config('torrente.deepl.keep', []));
        if ($keep !== []) {
            usort($keep, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $pattern = '/(?<![\p{L}\p{N}])('.implode('|', array_map(fn ($k) => preg_quote($k, '/'), $keep)).')(?![\p{L}\p{N}])/u';
            $texts = array_map(fn ($t) => preg_replace_callback('/(<[^>]*>)|([^<]+)/u',
                fn ($m) => $m[1] !== '' ? $m[1] : preg_replace($pattern, '<keep>$1</keep>', $m[2]), $t), $texts);
        }

        try {
            $response = Http::withHeaders(['Authorization' => 'DeepL-Auth-Key '.$key])
                ->timeout((int) config('torrente.deepl.timeout', 20))
                ->acceptJson()->asJson()
                ->post($endpoint, [
                    'text' => array_values($texts),
                    'source_lang' => strtoupper($sourceLocale),
                    'target_lang' => $target,
                    'tag_handling' => 'html',
                    'ignore_tags' => ['keep'],
                    'preserve_formatting' => true,
                ]);
            if (! $response->successful()) {
                report(new \RuntimeException('DeepL: HTTP '.$response->status()));

                return null;
            }
            $out = array_map(fn ($t) => str_replace(['<keep>', '</keep>'], '', (string) $t), array_column($response->json('translations') ?? [], 'text'));

            return count($out) === count($texts) ? $out : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}

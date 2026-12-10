<?php

namespace App\Console\Commands;

use App\Models\Node;
use App\Support\Translation\DeepL;
use App\Support\Translation\NodeTranslator;
use Illuminate\Console\Command;

class TranslateContent extends Command
{
    protected $signature = 'torrente:translate {--locale=* : solo queste lingue (es. --locale=en)} {--limit=0 : massimo di contenuti da tradurre}';

    protected $description = 'Traduce con DeepL articoli e pagine in tutte le lingue del sito (serve DEEPL_API_KEY)';

    public function handle(NodeTranslator $translator): int
    {
        if (! DeepL::enabled()) {
            $this->error('Imposta DEEPL_API_KEY nel file .env (la chiave gratuita va bene).');

            return self::FAILURE;
        }

        $locales = $this->option('locale') ?: null;
        $limit = (int) $this->option('limit');
        $count = 0;
        $failed = 0;

        foreach (Node::originals()->orderByDesc('published_at')->cursor() as $node) {
            foreach ($locales ?? NodeTranslator::targetLocales($node) as $locale) {
                if (! $translator->needsTranslation($node, $locale)) {
                    continue;
                }
                $translator->translate($node, $locale) && ! $translator->needsTranslation($node, $locale) ? $count++ : $failed++;
                if ($limit > 0 && $count >= $limit) {
                    break 2;
                }
            }
        }

        $this->info("Traduzioni create o aggiornate: {$count}".($failed ? ", non riuscite: {$failed}" : '').'.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

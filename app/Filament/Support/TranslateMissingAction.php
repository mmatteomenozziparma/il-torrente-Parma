<?php

namespace App\Filament\Support;

use App\Models\Node;
use App\Support\Translation\DeepL;
use App\Support\Translation\NodeTranslator;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Pulsante "Traduci i contenuti mancanti" per chi non ha il terminale (hosting FTP):
 * a ogni clic fa un blocco di traduzioni, così la pagina non va in timeout.
 */
class TranslateMissingAction
{
    public static function make(string $type, int $batch = 10): Action
    {
        return Action::make('translateMissing')
            ->label('Traduci i contenuti mancanti')
            ->icon('heroicon-o-language')
            ->color('gray')
            ->visible(fn () => DeepL::enabled())
            ->action(function () use ($type, $batch) {
                $translator = app(NodeTranslator::class);
                $done = $failed = $left = 0;
                foreach (Node::where('type', $type)->originals()->orderByDesc('published_at')->get() as $node) {
                    foreach (NodeTranslator::targetLocales($node) as $locale) {
                        if (! $translator->needsTranslation($node, $locale)) {
                            continue;
                        }
                        if ($done + $failed >= $batch) {
                            $left++;

                            continue;
                        }
                        $translator->translate($node, $locale);
                        $translator->needsTranslation($node, $locale) ? $failed++ : $done++;
                    }
                }

                Notification::make()
                    ->title($done + $failed === 0 ? 'Tutto è già tradotto' : "Traduzioni fatte: {$done}".($failed ? ", non riuscite: {$failed}" : ''))
                    ->body($left > 0 ? "Ne mancano ancora {$left}: premi di nuovo il pulsante." : null)
                    ->color($failed ? 'warning' : 'success')->send();
            });
    }
}

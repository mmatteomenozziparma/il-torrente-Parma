<?php

namespace App\Filament\Support;

use App\Models\Node;
use App\Support\Translation\DeepL;
use App\Support\Translation\NodeTranslator;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * Dopo ogni salvataggio in redazione traduce l'articolo o la pagina in tutte le lingue
 * del sito con DeepL (se DEEPL_API_KEY è impostata). Le traduzioni scritte a mano restano.
 */
trait TranslatesRecord
{
    protected function afterCreate(): void
    {
        $this->translateRecord(false);
    }

    protected function afterSave(): void
    {
        $this->translateRecord(false);
    }

    protected function translateAction(): Action
    {
        return Action::make('translate')
            ->label('Aggiorna traduzioni')
            ->icon('heroicon-o-language')
            ->visible(fn () => DeepL::enabled())
            ->action(fn () => $this->translateRecord(true));
    }

    private function translateRecord(bool $explicit): void
    {
        /** @var Node $record */
        $record = $this->getRecord();
        if (! DeepL::enabled()) {
            return;
        }

        $done = app(NodeTranslator::class)->translateAll($record->fresh());
        $missing = array_keys(array_filter($done, fn ($ok) => ! $ok));

        if ($missing === []) {
            if ($explicit) {
                Notification::make()->title('Traduzioni aggiornate in '.count($done).' lingue')->success()->send();
            }

            return;
        }
        Notification::make()
            ->title('Traduzione automatica non riuscita per: '.implode(', ', $missing))
            ->body('Il contenuto è salvato. Riprova più tardi con «Aggiorna traduzioni»: nel frattempo quelle lingue vedono il testo italiano.')
            ->warning()->send();
    }
}

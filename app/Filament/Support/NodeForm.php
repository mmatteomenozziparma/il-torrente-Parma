<?php

namespace App\Filament\Support;

use App\Models\Media;
use App\Models\Node;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

/** Modulo condiviso da Articoli e Pagine (stesso modello Node, bundle diverso). */
class NodeForm
{
    public static function configure(Schema $schema, string $type): Schema
    {
        $isArticle = $type === Node::TYPE_ARTICLE;

        return $schema->columns(3)->components([
            Section::make('Contenuto')->columnSpan(2)->schema([
                Hidden::make('type')->default($type),
                TextInput::make('title')->label('Titolo')->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (?string $state, Set $set, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->label('Indirizzo (slug)')->required()->maxLength(255)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, $get) => $rule->where('type', $type)->where('langcode', $get('langcode') ?? 'it'))
                    ->helperText('Solo lettere minuscole, numeri e trattini.'),
                Textarea::make('summary')->label('Sommario / occhiello')->rows(3)->maxLength(500),
                RichEditor::make('body')->label('Testo')
                    ->toolbarButtons([['bold', 'italic', 'underline', 'strike', 'link'], ['h2', 'h3', 'blockquote', 'bulletList', 'orderedList'], ['undo', 'redo']])
                    ->helperText('Il testo viene ripulito automaticamente (niente script o codice incorporato).'),
                RichEditor::make('easy_body')->label('Versione facile da leggere')
                    ->toolbarButtons([['bold', 'link'], ['h3', 'bulletList'], ['undo', 'redo']])
                    ->helperText('Facoltativa. Frasi brevi, parole di tutti i giorni, un\'idea per frase. Sulla pagina compare il pulsante «Facile da leggere».'),
            ]),
            Section::make('Pubblicazione')->columnSpan(1)->schema([
                Toggle::make('status')->label('Pubblicato')->default(false),
                DateTimePicker::make('published_at')->label('Data di pubblicazione')->default(now())->seconds(false),
                Select::make('langcode')->label('Lingua')->options(collect(config('torrente.locales'))->map(fn ($l) => $l['label']))->default('it')->required(),
                Select::make('translation_of')->label('Traduzione di')
                    ->relationship('source', 'title', fn ($query) => $query->where('type', $type)->where('langcode', 'it'))
                    ->searchable()->preload()->visible($isArticle),
                ...($isArticle ? [
                    Toggle::make('promote')->label('In evidenza in home')->default(true),
                    Toggle::make('sticky')->label('Fissato in alto'),
                    TextInput::make('byline')->label('Firma')->default('Redazione')->maxLength(120),
                    Select::make('categories')->label('Sezioni')->multiple()->preload()
                        ->relationship('categories', 'name', fn ($query) => $query->where('vocabulary', 'category')),
                    Select::make('tags')->label('Hashtag')->multiple()->preload()
                        ->relationship('tags', 'name', fn ($query) => $query->where('vocabulary', 'tags')),
                    Select::make('image_id')->label('Miniatura')
                        ->relationship('image', 'name', fn ($query) => $query->where('bundle', Media::BUNDLE_IMAGE))->searchable()->preload(),
                    Select::make('document_id')->label('PDF allegato')
                        ->relationship('document', 'name', fn ($query) => $query->where('bundle', Media::BUNDLE_DOCUMENT))->searchable()->preload(),
                    TextInput::make('video_url')->label('Video YouTube (URL)')->url()->maxLength(500)
                        ->regex('~^https://(www\.)?(youtube\.com|youtu\.be)/~'),
                    TextInput::make('source_name')->label('Fonte (testo)')->maxLength(255),
                    TextInput::make('source_url')->label('Fonte (link)')->url()->maxLength(1000),
                    Select::make('comment_status')->label('Commenti')->options(['open' => 'Aperti', 'closed' => 'Chiusi'])->default('open'),
                ] : [
                    TextInput::make('legacy_path')->label('Percorso pubblico')->helperText('Es. /privacy-policy')->maxLength(255),
                    Hidden::make('comment_status')->default('closed'),
                ]),
            ]),
        ]);
    }
}

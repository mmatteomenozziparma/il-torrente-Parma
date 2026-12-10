<?php

namespace App\Filament\Resources\Terms;

use App\Filament\Resources\Terms\Pages\CreateTerm;
use App\Filament\Resources\Terms\Pages\EditTerm;
use App\Filament\Resources\Terms\Pages\ListTerms;
use App\Models\Term;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TermResource extends Resource
{
    protected static ?string $model = Term::class;

    protected static ?string $slug = 'tassonomie';

    protected static ?string $modelLabel = 'sezione / hashtag';

    protected static ?string $pluralModelLabel = 'sezioni e hashtag';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    private const VOCABS = ['category' => 'Sezione', 'tags' => 'Hashtag'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('vocabulary')->label('Tipo')->options(self::VOCABS)->required()->default('category'),
            TextInput::make('name')->label('Nome')->required()->maxLength(100),
            TextInput::make('slug')->required()->maxLength(100)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),
            TextInput::make('weight')->label('Ordine')->numeric()->default(0),
            Textarea::make('description')->label('Descrizione')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('weight')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable(),
                TextColumn::make('vocabulary')->label('Tipo')->formatStateUsing(fn ($state) => self::VOCABS[$state] ?? $state)->badge(),
                TextColumn::make('slug'),
                TextColumn::make('nodes_count')->label('Articoli')->counts('nodes'),
            ])
            ->filters([SelectFilter::make('vocabulary')->label('Tipo')->options(self::VOCABS)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTerms::route('/'),
            'create' => CreateTerm::route('/create'),
            'edit' => EditTerm::route('/{record}/edit'),
        ];
    }
}

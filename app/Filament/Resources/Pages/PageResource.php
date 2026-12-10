<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Support\NodeForm;
use App\Filament\Support\NodeTable;
use App\Models\Node;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PageResource extends Resource
{
    protected static ?string $model = Node::class;

    protected static ?string $slug = 'pagine';

    protected static ?string $modelLabel = 'pagina';

    protected static ?string $pluralModelLabel = 'pagine';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', Node::TYPE_PAGE)->whereNull('translation_of');
    }

    public static function form(Schema $schema): Schema
    {
        return NodeForm::configure($schema, Node::TYPE_PAGE);
    }

    public static function table(Table $table): Table
    {
        return NodeTable::configure($table, false);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}

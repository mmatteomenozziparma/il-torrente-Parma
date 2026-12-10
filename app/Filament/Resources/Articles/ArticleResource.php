<?php

namespace App\Filament\Resources\Articles;

use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Support\NodeForm;
use App\Filament\Support\NodeTable;
use App\Models\Node;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArticleResource extends Resource
{
    protected static ?string $model = Node::class;

    protected static ?string $slug = 'articoli';

    protected static ?string $modelLabel = 'articolo';

    protected static ?string $pluralModelLabel = 'articoli';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', Node::TYPE_ARTICLE)->whereNull('translation_of');
    }

    public static function form(Schema $schema): Schema
    {
        return NodeForm::configure($schema, Node::TYPE_ARTICLE);
    }

    public static function table(Table $table): Table
    {
        return NodeTable::configure($table, true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }
}

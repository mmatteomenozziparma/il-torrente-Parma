<?php

namespace App\Filament\Support;

use App\Models\Node;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class NodeTable
{
    public static function configure(Table $table, bool $isArticle): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns(array_filter([
                TextColumn::make('title')->label('Titolo')->searchable()->limit(70)->wrap(),
                $isArticle ? TextColumn::make('categories.name')->label('Sezioni')->badge() : null,
                TextColumn::make('langcode')->label('Lingua')->badge(),
                IconColumn::make('status')->label('Pubblicato')->boolean(),
                TextColumn::make('published_at')->label('Data')->dateTime('d/m/Y H:i')->sortable(),
            ]))
            ->filters(array_filter([
                TernaryFilter::make('status')->label('Pubblicato'),
                $isArticle ? SelectFilter::make('categories')->label('Sezione')->relationship('categories', 'name') : null,
            ]))
            ->recordActions([
                Action::make('view')->label('Vedi')->icon('heroicon-o-eye')
                    ->url(fn (Node $record) => $record->url(), shouldOpenInNewTab: true),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}

<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Support\TranslateMissingAction;
use App\Models\Node;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            TranslateMissingAction::make(Node::TYPE_ARTICLE),
            ...(ArticleResource::canCreate() ? [CreateAction::make()] : []),
        ];
    }
}

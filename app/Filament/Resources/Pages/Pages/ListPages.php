<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\TranslateMissingAction;
use App\Models\Node;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            TranslateMissingAction::make(Node::TYPE_PAGE),
            ...(PageResource::canCreate() ? [CreateAction::make()] : []),
        ];
    }
}

<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\TranslatesRecord;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use TranslatesRecord;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->translateAction(), DeleteAction::make()];
    }
}

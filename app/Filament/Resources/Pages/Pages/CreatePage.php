<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\TranslatesRecord;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    use TranslatesRecord;

    protected static string $resource = PageResource::class;
}

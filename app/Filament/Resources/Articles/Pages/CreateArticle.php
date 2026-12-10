<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Support\TranslatesRecord;
use Filament\Resources\Pages\CreateRecord;

class CreateArticle extends CreateRecord
{
    use TranslatesRecord;

    protected static string $resource = ArticleResource::class;
}

<?php

namespace App\Filament\Resources\Media;

use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Models\Media;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MediaResource extends Resource
{
    protected static ?string $model = Media::class;

    protected static ?string $slug = 'media';

    protected static ?string $modelLabel = 'file';

    protected static ?string $pluralModelLabel = 'immagini e file';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    private const BUNDLES = ['image' => 'Immagine', 'document' => 'Documento PDF', 'video_file' => 'Video MP4'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('bundle')->label('Tipo')->options(self::BUNDLES)->required()->default('image')->live(),
            TextInput::make('name')->label('Nome')->required()->maxLength(255),
            // Solo tipi di file sicuri, dimensione limitata, nome file casuale (niente path traversal).
            FileUpload::make('path')->label('File')->disk('public')->directory('uploads')
                ->visibility('public')
                ->acceptedFileTypes(fn (Get $get) => match ($get('bundle')) {
                    'document' => ['application/pdf'],
                    'video_file' => ['video/mp4'],
                    default => ['image/jpeg', 'image/png', 'image/webp'],
                })
                ->maxSize(fn (Get $get) => $get('bundle') === 'video_file' ? 51200 : 10240)
                ->columnSpanFull(),
            TextInput::make('alt')->label('Testo alternativo (accessibilità)')->maxLength(500)->columnSpanFull()
                ->visible(fn (Get $get) => $get('bundle') === 'image'),
            TextInput::make('remote_url')->label('URL remoto (se il file non è caricato)')->url()->maxLength(1000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')
            ->columns([
                ImageColumn::make('preview')->label('')->getStateUsing(fn (Media $r) => $r->bundle === 'image' ? $r->url() : null)->height(48),
                TextColumn::make('name')->label('Nome')->searchable()->limit(50),
                TextColumn::make('bundle')->label('Tipo')->formatStateUsing(fn ($state) => self::BUNDLES[$state] ?? $state)->badge(),
                TextColumn::make('path')->label('Locale')->placeholder('— remoto —')->limit(30),
            ])
            ->filters([SelectFilter::make('bundle')->label('Tipo')->options(self::BUNDLES)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMedia::route('/'),
            'create' => CreateMedia::route('/create'),
            'edit' => EditMedia::route('/{record}/edit'),
        ];
    }
}

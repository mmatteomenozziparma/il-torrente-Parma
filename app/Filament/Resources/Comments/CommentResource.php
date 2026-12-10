<?php

namespace App\Filament\Resources\Comments;

use App\Filament\Resources\Comments\Pages\EditComment;
use App\Filament\Resources\Comments\Pages\ListComments;
use App\Models\Comment;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CommentResource extends Resource
{
    protected static ?string $model = Comment::class;

    protected static ?string $slug = 'commenti';

    protected static ?string $modelLabel = 'commento';

    protected static ?string $pluralModelLabel = 'commenti';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    private const STATUSES = ['pending' => 'Da moderare', 'published' => 'Pubblicato', 'hidden' => 'Nascosto'];

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Comment::where('status', Comment::STATUS_PENDING)->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')->label('Testo')->rows(6)->required()->maxLength(3000)->columnSpanFull(),
            Select::make('status')->label('Stato')->options(self::STATUSES)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('body')->label('Commento')->limit(80)->wrap()->searchable(),
                TextColumn::make('user.name')->label('Autore'),
                TextColumn::make('node.title')->label('Articolo')->limit(40),
                TextColumn::make('status')->label('Stato')->badge()->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning', 'published' => 'success', default => 'gray'
                    }),
                TextColumn::make('created_at')->label('Data')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label('Stato')->options(self::STATUSES)])
            ->recordActions([
                Action::make('approve')->label('Approva')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (Comment $r) => $r->status !== Comment::STATUS_PUBLISHED)
                    ->action(fn (Comment $r) => $r->forceFill(['status' => Comment::STATUS_PUBLISHED])->save()),
                Action::make('hide')->label('Nascondi')->icon('heroicon-o-eye-slash')->color('gray')
                    ->visible(fn (Comment $r) => $r->status === Comment::STATUS_PUBLISHED)
                    ->action(fn (Comment $r) => $r->forceFill(['status' => Comment::STATUS_HIDDEN])->save()),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListComments::route('/'),
            'edit' => EditComment::route('/{record}/edit'),
        ];
    }
}

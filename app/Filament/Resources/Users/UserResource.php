<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Gestione utenti: solo per gli amministratori. */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'utenti';

    protected static ?string $modelLabel = 'utente';

    protected static ?string $pluralModelLabel = 'utenti';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    private const ROLES = ['reader' => 'Lettore', 'editor' => 'Redazione', 'admin' => 'Amministratore'];

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canViewAny() && $record->getKey() !== auth()->id();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nome')->disabled(),
            TextInput::make('email')->disabled(),
            // Ruolo e blocco non sono "fillable": vengono salvati esplicitamente in EditUser.
            Select::make('role')->label('Ruolo')->options(self::ROLES)->required()
                ->disabled(fn (?User $record) => $record?->is(auth()->user())),
            Toggle::make('blocked')->label('Account sospeso')
                ->disabled(fn (?User $record) => $record?->is(auth()->user())),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->label('Ruolo')->badge()->formatStateUsing(fn ($s) => self::ROLES[$s] ?? $s),
                TextColumn::make('provider')->label('Accesso')->placeholder('email'),
                IconColumn::make('blocked')->label('Sospeso')->boolean(),
                TextColumn::make('created_at')->label('Iscritto')->date('d/m/Y')->sortable(),
            ])
            ->filters([SelectFilter::make('role')->label('Ruolo')->options(self::ROLES)])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}

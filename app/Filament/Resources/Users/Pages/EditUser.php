<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        if (! $record->is(auth()->user())) {
            $record->forceFill([
                'role' => $data['role'] ?? $record->role,
                'blocked' => (bool) ($data['blocked'] ?? $record->blocked),
            ])->save();
        }

        return $record;
    }
}

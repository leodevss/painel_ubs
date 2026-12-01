<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Editando a si mesmo: não pode trocar o próprio perfil.
        if ($this->record->is(auth()->user())) {
            $data['role'] = $this->record->role->value;
            $data['active'] = true;
        }

        return UserResourceGuard::apply($data, $this->record->is(auth()->user()));
    }
}

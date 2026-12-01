<?php

namespace App\Filament\Resources\Devices\Pages;

use App\Filament\Resources\Devices\Actions\PairingLink;
use App\Filament\Resources\Devices\DeviceResource;
use App\Models\Device;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateDevice extends CreateRecord
{
    protected static string $resource = DeviceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Placeholder até o token real ser emitido logo abaixo.
        $data['token_hash'] = Device::hashToken(Str::random(64));

        return $data;
    }

    protected function afterCreate(): void
    {
        PairingLink::issueAndNotify($this->record);
    }

    protected function getCreatedNotification(): ?\Filament\Notifications\Notification
    {
        return null;
    }
}

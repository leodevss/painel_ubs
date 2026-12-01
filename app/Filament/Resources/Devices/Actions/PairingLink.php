<?php

namespace App\Filament\Resources\Devices\Actions;

use App\Models\Device;
use Filament\Notifications\Notification;

/** Gera um token novo (o antigo deixa de valer) e mostra o link de vinculação uma única vez. */
class PairingLink
{
    public static function issueAndNotify(Device $device): void
    {
        $token = $device->issueToken();
        $url = $device->pairingUrl($token);

        activity('dispositivo')->causedBy(auth()->user())->performedOn($device)->log('link de vinculação gerado');

        Notification::make()
            ->title("Link de vinculação da {$device->name}")
            ->body("Abra este endereço no navegador da TV (Fully Kiosk). Ele só é mostrado agora:\n\n{$url}\n\nOu digite o código na tela da TV: {$token}")
            ->success()
            ->persistent()
            ->send();
    }
}

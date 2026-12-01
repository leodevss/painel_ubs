<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DeviceType: string implements HasLabel
{
    case Tv = 'tv';
    case Kiosk = 'totem';

    public function getLabel(): string
    {
        return match ($this) {
            self::Tv => 'TV (sala de espera)',
            self::Kiosk => 'Totem (v2)',
        };
    }
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TenantStatus: string implements HasLabel, HasColor
{
    case Trial = 'piloto';
    case Active = 'ativo';
    case Suspended = 'suspenso';

    public function getLabel(): string
    {
        return match ($this) {
            self::Trial => 'Piloto',
            self::Active => 'Ativo',
            self::Suspended => 'Suspenso',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Trial => 'info',
            self::Active => 'success',
            self::Suspended => 'danger',
        };
    }
}

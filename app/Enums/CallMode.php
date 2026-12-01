<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CallMode: string implements HasLabel
{
    case Ticket = 'senha';
    case Name = 'nome';
    case Both = 'ambos';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ticket => 'Só senha',
            self::Name => 'Nome abreviado',
            self::Both => 'Nome abreviado e senha',
        };
    }
}

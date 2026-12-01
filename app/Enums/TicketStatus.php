<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TicketStatus: string implements HasLabel, HasColor
{
    case Waiting = 'aguardando';
    case Called = 'chamado';
    case InService = 'em_atendimento';
    case Finished = 'finalizado';
    case Absent = 'ausente';
    case Forwarded = 'encaminhado';

    public function getLabel(): string
    {
        return match ($this) {
            self::Waiting => 'Aguardando',
            self::Called => 'Chamado',
            self::InService => 'Em atendimento',
            self::Finished => 'Finalizado',
            self::Absent => 'Não compareceu',
            self::Forwarded => 'Encaminhado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Waiting => 'gray',
            self::Called => 'warning',
            self::InService => 'info',
            self::Finished => 'success',
            self::Absent => 'danger',
            self::Forwarded => 'primary',
        };
    }

    /** Status em que o ticket ainda está "vivo" na unidade. */
    public static function open(): array
    {
        return [self::Waiting, self::Called, self::InService];
    }
}

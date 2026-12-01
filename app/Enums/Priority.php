<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Prioridade legal de atendimento (Lei 10.048/2000 e Estatuto da Pessoa Idosa).
 * 80+ tem prioridade sobre as demais prioridades.
 */
enum Priority: string implements HasLabel
{
    case None = 'nenhuma';
    case Elderly60 = 'idoso_60';
    case Elderly80 = 'idoso_80';
    case Pregnant = 'gestante';
    case Disabled = 'pcd';
    case Lactating = 'lactante';
    case ChildLap = 'crianca_colo';

    public function getLabel(): string
    {
        return match ($this) {
            self::None => 'Sem prioridade',
            self::Elderly60 => 'Idoso 60+',
            self::Elderly80 => 'Idoso 80+',
            self::Pregnant => 'Gestante',
            self::Disabled => 'Pessoa com deficiência',
            self::Lactating => 'Lactante',
            self::ChildLap => 'Pessoa com criança de colo',
        };
    }

    /** Peso na ordenação da fila: maior é chamado antes. */
    public function rank(): int
    {
        return match ($this) {
            self::None => 0,
            self::Elderly80 => 2,
            default => 1,
        };
    }

    public function isPreferential(): bool
    {
        return $this !== self::None;
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $p) => [$p->value => $p->getLabel()])->all();
    }
}

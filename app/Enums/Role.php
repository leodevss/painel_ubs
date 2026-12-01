<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Manager = 'gestor';
    case Coordinator = 'coordenador';
    case Reception = 'recepcao';
    case Professional = 'profissional';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Manager => 'Gestor da secretaria',
            self::Coordinator => 'Coordenador da UBS',
            self::Reception => 'Recepção',
            self::Professional => 'Profissional',
        };
    }

    /** Papéis que entram no painel administrativo (Filament). */
    public function canAccessAdmin(): bool
    {
        return in_array($this, [self::SuperAdmin, self::Manager, self::Coordinator], true);
    }

    /** Papéis que podem ser atribuídos por quem tem este papel. */
    public function assignableRoles(): array
    {
        return match ($this) {
            self::SuperAdmin => self::cases(),
            self::Manager => [self::Manager, self::Coordinator, self::Reception, self::Professional],
            self::Coordinator => [self::Reception, self::Professional],
            default => [],
        };
    }

    public static function options(array $roles = null): array
    {
        return collect($roles ?? self::cases())
            ->mapWithKeys(fn (self $r) => [$r->value => $r->label()])
            ->all();
    }
}

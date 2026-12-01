<?php

namespace App\Filament\Concerns;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;

/**
 * Acesso a um recurso por perfil. Cada recurso diz quem vê (accessRoles)
 * e quem altera (manageRoles). Registros fora do município/UBS do usuário
 * já ficam de fora pela consulta (TenantScope + visibleTo).
 */
trait HasRoleAccess
{
    /** @return Role[] */
    abstract protected static function accessRoles(): array;

    /** @return Role[] */
    protected static function manageRoles(): array
    {
        return static::accessRoles();
    }

    protected static function userIn(array $roles): bool
    {
        $user = auth()->user();

        return $user && $user->active && $user->hasRoleIn(Role::SuperAdmin, ...$roles);
    }

    public static function canViewAny(): bool
    {
        return static::userIn(static::accessRoles());
    }

    public static function canCreate(): bool
    {
        return static::userIn(static::manageRoles());
    }

    public static function canEdit(Model $record): bool
    {
        return static::userIn(static::manageRoles());
    }

    public static function canDelete(Model $record): bool
    {
        return static::userIn(static::manageRoles());
    }

    public static function canDeleteAny(): bool
    {
        return static::userIn(static::manageRoles());
    }
}

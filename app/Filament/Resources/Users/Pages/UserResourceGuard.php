<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\Role;
use Illuminate\Validation\ValidationException;

/** Garante no servidor que ninguém cria usuário fora do seu município/UBS ou com papel acima do seu. */
class UserResourceGuard
{
    public static function apply(array $data, bool $editingSelf = false): array
    {
        $me = auth()->user();
        $role = Role::from($data['role']);

        if (! $editingSelf && ! in_array($role, $me->role->assignableRoles(), true)) {
            throw ValidationException::withMessages(['data.role' => 'Você não pode atribuir este perfil.']);
        }

        if (! $me->isSuperAdmin()) {
            $data['tenant_id'] = $me->tenant_id;
        }

        if ($me->role === Role::Coordinator) {
            $data['unit_id'] = $me->unit_id;
        }

        if (in_array($role, [Role::SuperAdmin, Role::Manager], true)) {
            $data['unit_id'] = null;
        }

        if ($role === Role::SuperAdmin) {
            $data['tenant_id'] = null;
        }

        return $data;
    }
}

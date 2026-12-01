<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso: ->middleware('role:recepcao,coordenador') */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->active) {
            abort(403);
        }

        $allowed = array_map(fn ($r) => Role::from($r), $roles);

        if (! $user->hasRoleIn(Role::SuperAdmin, ...$allowed)) {
            abort(403, 'Seu perfil não tem acesso a esta tela.');
        }

        return $next($request);
    }
}

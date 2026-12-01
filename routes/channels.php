<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Canal privado da UBS (usuários logados). A TV autoriza pela rota /tv/api/broadcasting/auth.
Broadcast::channel('unit.{unitId}', function (User $user, int $unitId) {
    return $user->active && $user->canAccessUnit($unitId);
});

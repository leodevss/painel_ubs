<?php

namespace App\Support\Tenancy;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Guarda o município (tenant) da requisição atual.
 *
 * - Usuários logados: o tenant do próprio usuário (super admin não tem tenant e vê tudo).
 * - TV/totem: definido pelo middleware do dispositivo.
 * - Jobs e comandos: definido explicitamente com run().
 */
class TenantContext
{
    private ?int $tenantId = null;

    private bool $explicit = false;

    public function set(?int $tenantId): void
    {
        $this->tenantId = $tenantId;
        $this->explicit = true;
    }

    public function clear(): void
    {
        $this->tenantId = null;
        $this->explicit = false;
    }

    public function id(): ?int
    {
        if ($this->explicit) {
            return $this->tenantId;
        }

        $user = Auth::guard('web')->hasUser() ? Auth::guard('web')->user() : null;

        return $user instanceof User ? $user->tenant_id : null;
    }

    /** Super admin (sem tenant) ou contexto de sistema não aplicam filtro. */
    public function shouldScope(): bool
    {
        return $this->id() !== null;
    }

    /** Executa um trecho de código "como" um município. */
    public function run(?int $tenantId, callable $callback): mixed
    {
        [$previous, $wasExplicit] = [$this->tenantId, $this->explicit];
        $this->set($tenantId);

        try {
            return $callback();
        } finally {
            $this->tenantId = $previous;
            $this->explicit = $wasExplicit;
        }
    }
}

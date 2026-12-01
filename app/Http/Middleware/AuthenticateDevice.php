<?php

namespace App\Http\Middleware;

use App\Models\Device;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** TV/totem: autentica pelo token do dispositivo (header Authorization: Bearer ...). */
class AuthenticateDevice
{
    public function handle(Request $request, Closure $next): Response
    {
        $device = Device::findByToken($request->bearerToken());

        if (! $device || ! $device->unit?->active) {
            return response()->json(['message' => 'Dispositivo não autorizado.'], 401);
        }

        app(TenantContext::class)->set($device->tenant_id);
        $request->attributes->set('device', $device);

        // Heartbeat leve: no máximo uma escrita a cada 30s por TV.
        if (! $device->last_seen_at || $device->last_seen_at->lt(now()->subSeconds(30))) {
            $device->forceFill([
                'last_seen_at' => now(),
                'last_ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
            ])->saveQuietly();
        }

        return $next($request);
    }
}

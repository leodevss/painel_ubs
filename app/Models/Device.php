<?php

namespace App\Models;

use App\Enums\DeviceType;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** TV da sala de espera (ou totem). Autenticada por token revogável. */
class Device extends Model
{
    use BelongsToTenant, BelongsToUnit, LogsActivity;

    public const ONLINE_THRESHOLD_SECONDS = 90;

    protected $fillable = [
        'tenant_id', 'unit_id', 'name', 'type', 'token_hash', 'last_seen_at', 'last_ip',
        'version', 'user_agent', 'media_cached', 'media_expected', 'revoked_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'type' => DeviceType::class,
            'last_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** Gera um token novo, guarda só o hash e devolve o token em texto (mostrado uma única vez). */
    public function issueToken(): string
    {
        $token = Str::random(48);
        $this->forceFill(['token_hash' => self::hashToken($token), 'revoked_at' => null])->save();

        return $token;
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(?string $token): ?self
    {
        if (blank($token)) {
            return null;
        }

        return static::withoutGlobalScopes()
            ->where('token_hash', self::hashToken($token))
            ->whereNull('revoked_at')
            ->first();
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gt(now()->subSeconds(self::ONLINE_THRESHOLD_SECONDS));
    }

    public function pairingUrl(string $token): string
    {
        return url('/tv').'#token='.$token;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'unit_id', 'revoked_at'])->logOnlyDirty()->useLogName('dispositivo');
    }
}

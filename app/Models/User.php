<?php

namespace App\Models;

use App\Enums\Role;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'tenant_id', 'unit_id', 'name', 'email', 'password', 'role', 'active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // A coluna "role" é a fonte da verdade; o spatie/permission fica sincronizado com ela.
        static::saved(function (User $user) {
            if ($user->wasChanged('role') || $user->wasRecentlyCreated) {
                $user->syncRoles([$user->role->value]);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isManager(): bool
    {
        return $this->role === Role::Manager;
    }

    public function hasRoleIn(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * IDs das UBS que o usuário pode ver. null = sem restrição de UBS
     * (super admin vê tudo; gestor vê todas do seu município via TenantScope).
     */
    public function visibleUnitIds(): ?array
    {
        if ($this->isSuperAdmin() || $this->isManager()) {
            return null;
        }

        return $this->unit_id ? [$this->unit_id] : [];
    }

    public function canAccessUnit(Unit|int $unit): bool
    {
        $unit = $unit instanceof Unit ? $unit : Unit::withoutGlobalScopes()->find($unit);

        if (! $unit) {
            return false;
        }

        return match (true) {
            $this->isSuperAdmin() => true,
            $this->isManager() => $unit->tenant_id === $this->tenant_id,
            default => $unit->id === $this->unit_id,
        };
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->active && $this->role?->canAccessAdmin();
    }

    /** Para onde mandar o usuário depois do login. */
    public function homeUrl(): string
    {
        return match ($this->role) {
            Role::Reception => route('reception.desk'),
            Role::Professional => route('professional.workstation'),
            default => url('/admin'),
        };
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'role', 'unit_id', 'active'])
            ->logOnlyDirty()
            ->useLogName('usuario');
    }
}

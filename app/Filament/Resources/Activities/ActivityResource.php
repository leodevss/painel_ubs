<?php

namespace App\Filament\Resources\Activities;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Tables\ActivitiesTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/** LGPD: quem chamou, quem acessou, quem exportou. Somente leitura. */
class ActivityResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $modelLabel = 'registro';

    protected static ?string $pluralModelLabel = 'auditoria';

    protected static ?string $navigationLabel = 'Auditoria (LGPD)';

    protected static ?int $navigationSort = 2;

    protected static function accessRoles(): array
    {
        return [Role::Manager];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** Gestor vê só as ações de usuários do próprio município. */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->with('causer')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q
                ->where('causer_type', (new User)->getMorphClass())
                ->whereIn('causer_id', User::query()->where('tenant_id', $user->tenant_id)->select('id')));
    }

    public static function table(Table $table): Table
    {
        return ActivitiesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivities::route('/'),
        ];
    }
}

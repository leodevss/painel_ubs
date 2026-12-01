<?php

namespace App\Filament\Resources\Users;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class UserResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $modelLabel = 'usuário';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 4;

    protected static function accessRoles(): array
    {
        return [Role::Manager, Role::Coordinator];
    }

    /**
     * Usuário não tem TenantScope (é ele quem define o tenant), então o filtro é feito aqui:
     * gestor vê o município; coordenador vê a sua UBS.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('tenant_id', $user->tenant_id)->where('role', '!=', Role::SuperAdmin))
            ->when($user->role === Role::Coordinator, fn ($q) => $q->where('unit_id', $user->unit_id));
    }

    /** Só altera quem tem papel que você pode atribuir (ou você mesmo). */
    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        return static::userIn(static::accessRoles())
            && ($record->is($user) || in_array($record->role, $user->role->assignableRoles(), true));
    }

    public static function canDelete(Model $record): bool
    {
        return ! $record->is(auth()->user()) && static::canEdit($record);
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}

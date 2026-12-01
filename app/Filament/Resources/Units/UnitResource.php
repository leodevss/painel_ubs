<?php

namespace App\Filament\Resources\Units;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Concerns\ScopedToUserUnits;
use App\Filament\Resources\Units\Pages\CreateUnit;
use App\Filament\Resources\Units\Pages\EditUnit;
use App\Filament\Resources\Units\Pages\ListUnits;
use App\Filament\Resources\Units\Schemas\UnitForm;
use App\Filament\Resources\Units\Tables\UnitsTable;
use App\Models\Unit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class UnitResource extends Resource
{
    use HasRoleAccess, ScopedToUserUnits;

    protected static ?string $model = Unit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $modelLabel = 'UBS';

    protected static ?string $pluralModelLabel = 'UBS';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 1;

    protected static function accessRoles(): array
    {
        return [Role::Manager, Role::Coordinator];
    }

    /** Coordenador ajusta a própria UBS, mas só a secretaria cria ou remove UBS. */
    public static function canCreate(): bool
    {
        return static::userIn([Role::Manager]);
    }

    public static function canDelete(Model $record): bool
    {
        return static::userIn([Role::Manager]);
    }

    public static function canDeleteAny(): bool
    {
        return static::userIn([Role::Manager]);
    }

    public static function form(Schema $schema): Schema
    {
        return UnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UnitsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUnits::route('/'),
            'create' => CreateUnit::route('/create'),
            'edit' => EditUnit::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Devices;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Concerns\ScopedToUserUnits;
use App\Filament\Resources\Devices\Pages\CreateDevice;
use App\Filament\Resources\Devices\Pages\EditDevice;
use App\Filament\Resources\Devices\Pages\ListDevices;
use App\Filament\Resources\Devices\Schemas\DeviceForm;
use App\Filament\Resources\Devices\Tables\DevicesTable;
use App\Models\Device;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** TVs das salas de espera: vinculação, status online e revogação. */
class DeviceResource extends Resource
{
    use HasRoleAccess, ScopedToUserUnits;

    protected static ?string $model = Device::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTv;

    protected static string|UnitEnum|null $navigationGroup = 'Dispositivos';

    protected static ?string $modelLabel = 'TV';

    protected static ?string $pluralModelLabel = 'TVs';

    protected static ?string $recordTitleAttribute = 'name';

    protected static function accessRoles(): array
    {
        return [Role::Manager, Role::Coordinator];
    }

    public static function form(Schema $schema): Schema
    {
        return DeviceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DevicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDevices::route('/'),
            'create' => CreateDevice::route('/create'),
            'edit' => EditDevice::route('/{record}/edit'),
        ];
    }
}

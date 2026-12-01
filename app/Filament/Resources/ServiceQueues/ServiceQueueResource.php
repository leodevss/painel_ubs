<?php

namespace App\Filament\Resources\ServiceQueues;

use App\Enums\Role;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Concerns\ScopedToUserUnits;
use App\Filament\Resources\ServiceQueues\Pages\CreateServiceQueue;
use App\Filament\Resources\ServiceQueues\Pages\EditServiceQueue;
use App\Filament\Resources\ServiceQueues\Pages\ListServiceQueues;
use App\Filament\Resources\ServiceQueues\Schemas\ServiceQueueForm;
use App\Filament\Resources\ServiceQueues\Tables\ServiceQueuesTable;
use App\Models\ServiceQueue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ServiceQueueResource extends Resource
{
    use HasRoleAccess, ScopedToUserUnits;

    protected static ?string $model = ServiceQueue::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Atendimento';

    protected static ?string $modelLabel = 'fila';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 3;

    protected static function accessRoles(): array
    {
        return [Role::Manager, Role::Coordinator];
    }

    public static function form(Schema $schema): Schema
    {
        return ServiceQueueForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceQueuesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceQueues::route('/'),
            'create' => CreateServiceQueue::route('/create'),
            'edit' => EditServiceQueue::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources\ServiceQueues\Schemas;

use App\Filament\Support\Fields;
use App\Models\Room;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ServiceQueueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Fields::unit(),
                TextInput::make('name')->label('Nome da fila')->required()->maxLength(60)->placeholder('Clínico geral'),
                TextInput::make('prefix')->label('Prefixo normal')->required()->maxLength(3)->default('N')
                    ->regex('/^[A-Z]{1,3}$/')->helperText('Ex.: N → N001, N002…'),
                TextInput::make('priority_prefix')->label('Prefixo preferencial')->required()->maxLength(3)->default('P')
                    ->regex('/^[A-Z]{1,3}$/')->helperText('Idosos, gestantes, PcD, lactantes. Ex.: P → P001'),
                Select::make('default_room_id')->label('Sala padrão (opcional)')
                    ->options(fn (Get $get) => Room::query()->where('unit_id', $get('unit_id'))->pluck('display_name', 'id')),
                TextInput::make('sort')->label('Ordem')->numeric()->default(0),
                Toggle::make('active')->label('Ativa')->default(true),
            ]),
        ]);
    }
}

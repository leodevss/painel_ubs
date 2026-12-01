<?php

namespace App\Filament\Resources\Devices\Schemas;

use App\Enums\DeviceType;
use App\Filament\Support\Fields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->description('Ao salvar, você recebe o link para abrir uma única vez na TV. Depois disso a TV fica vinculada.')
                ->columns(2)
                ->schema([
                    Fields::unit(),
                    TextInput::make('name')->label('Nome')->required()->maxLength(60)->placeholder('TV recepção'),
                    Select::make('type')->label('Tipo')->options([DeviceType::Tv->value => DeviceType::Tv->getLabel()])->default(DeviceType::Tv->value)->required(),
                ]),
        ]);
    }
}

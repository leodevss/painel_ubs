<?php

namespace App\Filament\Resources\Units\Schemas;

use App\Enums\CallMode;
use App\Filament\Support\Fields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Dados da UBS')->columns(2)->schema([
                Fields::tenant(),
                TextInput::make('name')->label('Nome')->required()->maxLength(255)->placeholder('UBS Centro'),
                TextInput::make('phone')->label('Telefone')->tel()->maxLength(20),
                TextInput::make('address')->label('Endereço')->maxLength(255)->columnSpanFull(),
                TimePicker::make('opens_at')->label('Abre às')->seconds(false)->default('07:00')->required(),
                TimePicker::make('closes_at')->label('Fecha às')->seconds(false)->default('17:00')->required(),
                Toggle::make('active')->label('Ativa')->default(true),
            ]),
            Section::make('Chamada na TV')
                ->description('Por padrão a TV mostra nome abreviado ("MARIA S.") e a senha. Nunca nome completo nem especialidade.')
                ->columns(3)
                ->schema([
                    Select::make('call_mode')->label('Modo de chamada')->options(CallMode::class)->default(CallMode::Both)->required(),
                    TextInput::make('recall_limit')->label('Máximo de chamadas por paciente')->numeric()->minValue(1)->maxValue(10)->default(3)->required(),
                    TextInput::make('call_display_seconds')->label('Tempo da chamada na tela (s)')->numeric()->minValue(5)->maxValue(60)->default(12)->required(),
                    TextInput::make('voice_rate')->label('Velocidade da voz')->numeric()->step(0.05)->minValue(0.5)->maxValue(1.5)->default(0.95)->required(),
                    TextInput::make('voice_volume')->label('Volume da voz (0 a 1)')->numeric()->step(0.1)->minValue(0)->maxValue(1)->default(1)->required(),
                    TextInput::make('voice_repeat')->label('Repetir a fala (vezes)')->numeric()->minValue(1)->maxValue(3)->default(2)->required(),
                ]),
        ]);
    }
}

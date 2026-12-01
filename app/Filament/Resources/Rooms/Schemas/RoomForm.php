<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Fields::unit(),
                TextInput::make('display_name')
                    ->label('Nome na TV')
                    ->helperText('Use "Sala 3", "Consultório 2". Nunca a especialidade ("Psicologia", "Sala de vacina").')
                    ->required()
                    ->maxLength(40)
                    ->notRegex('/\\b(psico\\w*|psiq\\w*|vacina\\w*|dst|ist|hiv|aids|gineco\\w*|odonto\\w*|dentista|sa[uú]de mental|tuberculose|hansen\\w*|pr[eé]-?natal)\\b/iu')
                    ->validationMessages(['not_regex' => 'Pela LGPD, a TV não pode mostrar a especialidade. Use um número de sala.']),
                TextInput::make('internal_type')->label('Uso interno (não aparece na TV)')->placeholder('Ex.: Vacina, Odontologia')->maxLength(60),
                TextInput::make('sort')->label('Ordem')->numeric()->default(0),
                Toggle::make('active')->label('Ativa')->default(true),
            ]),
        ]);
    }
}

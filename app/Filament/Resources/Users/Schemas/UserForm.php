<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use App\Filament\Support\Fields;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->label('Nome')->required()->maxLength(255),
                TextInput::make('email')->label('E-mail')->email()->required()->unique(ignoreRecord: true),
                Select::make('role')
                    ->label('Perfil')
                    ->options(fn () => Role::options(auth()->user()->role->assignableRoles()))
                    ->required()
                    ->live()
                    ->helperText('Recepção: gera senhas. Profissional: chama pacientes. Coordenador: configura a UBS. Gestor: todas as UBS do município.'),
                Fields::tenant()
                    ->required(fn (Get $get) => $get('role') !== Role::SuperAdmin->value)
                    ->hidden(fn (Get $get) => ! auth()->user()->isSuperAdmin() || $get('role') === Role::SuperAdmin->value),
                Fields::unit()
                    ->required(fn (Get $get) => in_array($get('role'), [Role::Coordinator->value, Role::Reception->value, Role::Professional->value], true))
                    ->hidden(fn (Get $get) => in_array($get('role'), [Role::SuperAdmin->value, Role::Manager->value], true))
                    ->helperText('Obrigatório para coordenador, recepção e profissional.'),
                TextInput::make('password')
                    ->label('Senha')
                    ->password()
                    ->revealable()
                    ->rule(Password::min(8)->letters()->numbers())
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn (string $operation) => $operation === 'edit' ? 'Deixe em branco para manter a senha atual.' : 'Mínimo 8 caracteres, com letras e números.'),
                Toggle::make('active')->label('Ativo')->default(true)->helperText('Usuário inativo não consegue entrar.'),
            ]),
        ]);
    }
}

<?php

namespace App\Filament\Resources\Tenants\Schemas;

use App\Enums\TenantStatus;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Município')->columns(2)->schema([
                TextInput::make('name')->label('Nome do município')->required()->maxLength(255),
                TextInput::make('state')->label('UF')->required()->length(2)->default('SC'),
                TextInput::make('cnpj')->label('CNPJ do Fundo/Secretaria')->mask('99.999.999/9999-99'),
                FileUpload::make('logo_path')->label('Logo da prefeitura')->image()->disk('public')->directory('logos')->maxSize(2048),
            ]),
            Section::make('Contrato')->columns(3)->schema([
                Select::make('status')->options(TenantStatus::class)->default(TenantStatus::Trial)->required(),
                Select::make('plan')->label('Plano')->options([
                    'mensal' => 'Implantação + mensalidade',
                    'perpetua' => 'Licença perpétua',
                    'piloto' => 'Piloto gratuito',
                ])->default('mensal')->required(),
                TextInput::make('retention_days')->label('Anonimizar pacientes após (dias)')->numeric()->minValue(1)->maxValue(365)->default(30)->required(),
            ]),
            Section::make('LGPD — Encarregado (DPO) da prefeitura')->columns(2)->schema([
                TextInput::make('dpo_name')->label('Nome'),
                TextInput::make('dpo_contact')->label('E-mail ou telefone'),
            ]),
        ]);
    }
}

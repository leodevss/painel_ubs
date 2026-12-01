<?php

namespace App\Filament\Resources\Activities\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Activitylog\Models\Activity;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Quando')->dateTime('d/m/Y H:i:s')->sortable(),
                TextColumn::make('causer.name')->label('Quem')->placeholder('Sistema')->searchable(),
                TextColumn::make('log_name')->label('Área')->badge(),
                TextColumn::make('description')->label('O quê')->searchable(),
                TextColumn::make('detail')->label('Detalhe')->state(function (Activity $r) {
                    $p = $r->properties;

                    return collect(['code' => 'senha', 'sala' => 'sala', 'ip' => 'IP', 'registros' => 'registros', 'periodo' => 'período'])
                        ->filter(fn ($label, $key) => $p->has($key))
                        ->map(fn ($label, $key) => "{$label}: {$p->get($key)}")
                        ->join(' · ') ?: null;
                })->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('log_name')->label('Área')->options([
                    'fila' => 'Fila e chamadas',
                    'acesso' => 'Login',
                    'relatorio' => 'Relatórios/exportação',
                    'lgpd' => 'Anonimização',
                    'usuario' => 'Usuários',
                    'dispositivo' => 'TVs',
                    'ubs' => 'UBS',
                ]),
            ]);
    }
}

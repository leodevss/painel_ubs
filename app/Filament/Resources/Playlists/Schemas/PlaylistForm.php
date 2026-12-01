<?php

namespace App\Filament\Resources\Playlists\Schemas;

use App\Filament\Support\Fields;
use App\Models\Media;
use App\Models\Unit;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PlaylistForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Playlist')->columns(2)->schema([
                Fields::tenant()->live(),
                TextInput::make('name')->label('Nome')->required()->maxLength(255)->placeholder('Campanhas de dezembro'),
                Toggle::make('active')->label('Ativa')->default(true),
                Toggle::make('all_units')->label('Rodar em todas as UBS')->default(true)->live(),
                Select::make('units')
                    ->label('UBS')
                    ->relationship('units', 'name', fn ($query) => $query->visibleTo(auth()->user()))
                    ->multiple()
                    ->preload()
                    ->visible(fn (Get $get) => ! $get('all_units'))
                    ->required(fn (Get $get) => ! $get('all_units')),
                DatePicker::make('starts_on')->label('Começa em')->helperText('Opcional'),
                DatePicker::make('ends_on')->label('Termina em')->afterOrEqual('starts_on')->helperText('Opcional'),
            ]),
            Section::make('Itens')
                ->description('Arraste para mudar a ordem. Imagens ficam na tela pelo tempo indicado.')
                ->schema([
                    Repeater::make('items')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('position')
                        ->reorderable()
                        ->columns(3)
                        ->addActionLabel('Adicionar vídeo ou imagem')
                        ->schema([
                            Select::make('media_id')
                                ->label('Vídeo ou imagem')
                                ->options(fn (Get $get) => Media::query()
                                    ->where('active', true)
                                    ->when($get('../../tenant_id'), fn ($q, $t) => $q->where('tenant_id', $t))
                                    ->orderBy('title')
                                    ->pluck('title', 'id'))
                                ->searchable()
                                ->required()
                                ->columnSpan(2),
                            TextInput::make('image_seconds')->label('Segundos (imagem)')->numeric()->minValue(3)->maxValue(120)->default(10),
                        ]),
                ]),
        ]);
    }
}

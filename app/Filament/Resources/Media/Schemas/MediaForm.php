<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MediaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->description('Prefira vídeo MP4 em 720p e comprimido (até ~50 MB): a TV baixa uma vez e guarda.')
                ->columns(2)
                ->schema([
                    Fields::tenant(),
                    TextInput::make('title')->label('Título')->required()->maxLength(255)->placeholder('Vacinação contra a gripe 2026'),
                    Hidden::make('disk')->default(fn () => config('filesystems.media_disk')),
                    FileUpload::make('path')
                        ->label('Arquivo')
                        ->disk(fn () => config('filesystems.media_disk'))
                        ->directory(fn () => 'media/'.(auth()->user()->tenant_id ?? 'geral'))
                        ->visibility('public')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(300 * 1024)
                        ->required()
                        ->columnSpanFull(),
                    Toggle::make('active')->label('Ativo')->default(true),
                ]),
        ]);
    }
}

<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use BackedEnum;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Visão geral';

    protected static ?string $navigationLabel = 'Visão geral';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    public function getSubheading(): ?string
    {
        $user = auth()->user();

        return 'Hoje, '.now()->translatedFormat('l, d \d\e F').' · '.($user->unit?->name ?? $user->tenant?->name ?? 'Todos os municípios');
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 5];
    }
}

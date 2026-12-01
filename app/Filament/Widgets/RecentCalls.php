<?php

namespace App\Filament\Widgets;

use App\Models\Call;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** O que apareceu na TV por último (mesmo texto da TV: sem nome completo). */
class RecentCalls extends TableWidget
{
    protected static ?string $heading = 'Últimas chamadas';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 2];

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Call::query()->visibleTo(auth()->user())->whereDate('called_at', today())->with('room', 'user')->latest('id'))
            ->paginated(false)
            ->poll('15s')
            ->defaultKeySort(false)
            ->modifyQueryUsing(fn ($query) => $query->limit(8))
            ->emptyStateHeading('Nenhuma chamada hoje')
            ->emptyStateIcon('heroicon-o-megaphone')
            ->columns([
                TextColumn::make('called_at')->label('Hora')->time('H:i')
                    ->description(fn (Call $r) => $r->user?->name ? str($r->user->name)->limit(14) : null),
                TextColumn::make('display_code')->label('Na TV')
                    ->state(fn (Call $r) => $r->display_name ?? $r->display_code)
                    ->description(fn (Call $r) => trim(($r->display_name ? $r->display_code : '').($r->attempt > 1 ? " · {$r->attempt}ª chamada" : ''), ' ·') ?: null)
                    ->weight('bold'),
                TextColumn::make('room.display_name')->label('Sala')->badge()->color('primary'),
            ]);
    }
}

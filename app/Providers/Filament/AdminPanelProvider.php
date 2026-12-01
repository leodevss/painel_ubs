<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\CallsPerHourChart;
use App\Filament\Widgets\RecentCalls;
use App\Filament\Widgets\TodayOverview;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->brandName('Painel UBS')
            ->brandLogo(fn () => view('filament.brand', ['dark' => ! request()->routeIs('filament.admin.auth.*')]))
            ->brandLogoHeight('2.5rem')
            ->colors([
                'primary' => Color::hex('#1b78c2'),
                'gray' => Color::Slate,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->font('Inter')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->darkMode(false)
            ->defaultAvatarProvider(\App\Filament\Support\InitialsAvatarProvider::class)
            ->topbar(false)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->renderHook('panels::head.end', fn () => new \Illuminate\Support\HtmlString('<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">'))
            ->navigationGroups([
                NavigationGroup::make('Atendimento'),
                NavigationGroup::make('Campanhas'),
                NavigationGroup::make('Dispositivos'),
                NavigationGroup::make('Relatórios'),
                NavigationGroup::make('Sistema'),
            ])
            ->navigationItems([
                NavigationItem::make('Tela da recepção')
                    ->url(fn () => route('reception.desk'))
                    ->icon(Heroicon::OutlinedComputerDesktop)
                    ->group('Atendimento')
                    ->sort(10),
                NavigationItem::make('Tela do profissional')
                    ->url(fn () => route('professional.workstation'))
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->group('Atendimento')
                    ->sort(11)
                    ->visible(fn () => auth()->user()?->unit_id !== null),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->widgets([TodayOverview::class, CallsPerHourChart::class, RecentCalls::class])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}

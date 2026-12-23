<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\IdentidadeVisual;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class JogadorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('jogador')
            ->path('jogador')
            ->viteTheme('resources/css/filament/jogador/theme.css')
            ->login(Login::class)
            ->brandName('Life Pong BH — Atleta')
            ->brandLogo(fn (): string => asset('images/logo-life-pong.png'))
            ->brandLogoHeight('2.4rem')
            ->favicon(fn (): string => asset('favicon.png'))
            ->colors(IdentidadeVisual::cores())
            ->discoverResources(in: app_path('Filament/Jogador/Resources'), for: 'App\Filament\Jogador\Resources')
            ->discoverPages(in: app_path('Filament/Jogador/Pages'), for: 'App\Filament\Jogador\Pages')
            ->discoverWidgets(in: app_path('Filament/Jogador/Widgets'), for: 'App\Filament\Jogador\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

<?php

namespace App\Providers\Filament;

use App\Filament\Auth\EditProfile;
use App\Filament\Auth\MagicLinkLogin;
use App\Http\Middleware\AuthenticateOrReadOnly;
use App\Http\Middleware\RefreshRememberCookie;
use Filament\Facades\Filament;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
            ->path('')
            ->brandName('Okovision')
            ->favicon(asset('favicon.svg'))
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->authGuard('okovision')
            ->login(MagicLinkLogin::class)
            ->profile(EditProfile::class)
            // Mode sombre : réglage du profil (jamais automatique). Clair pour les visiteurs de la démo.
            ->darkMode(fn () => (bool) Filament::auth()->user()?->dark_mode, isForced: true)
            ->colors([
                'primary' => Color::Orange,
                'gray' => Color::Stone,
            ])
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications(false)
            ->navigationGroups([
                NavigationGroup::make('Suivi'),
                NavigationGroup::make('Réglages'),
                NavigationGroup::make('Silo & entretien'),
                NavigationGroup::make('Alertes'),
                NavigationGroup::make('Administration')->collapsed(),
                NavigationGroup::make('Aide'),
            ])
            ->navigationItems([
                NavigationItem::make('Site et guides')
                    ->url('https://bertrandgorge.github.io/okovision/', shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedBookOpen)
                    ->group('Aide'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                RefreshRememberCookie::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Sans session : consultation en lecture seule (démo) au lieu de la redirection vers la connexion.
            // Persistant : s'applique aussi aux requêtes Livewire des pages.
            ->authMiddleware([
                AuthenticateOrReadOnly::class,
            ], isPersistent: true)
            ->renderHook(PanelsRenderHook::BODY_START, fn () => read_only() ? view('filament.read-only-banner') : '');
    }
}

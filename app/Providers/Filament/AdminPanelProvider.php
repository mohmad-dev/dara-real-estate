<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\BrokerageOverviewWidget;
use App\Filament\Widgets\PendingPropertiesWidget;
use App\Filament\Widgets\QuickActionsWidget;
use App\Filament\Widgets\RecentOpenInquiriesWidget;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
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
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->brandName(fn (): string => __('navigation.brand_name'))
            ->brandLogo(asset('images/brand/dara-mark.png'))
            ->darkModeBrandLogo(asset('images/brand/dara-mark-light.png'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('favicon.png'))
            ->font('IBM Plex Sans Arabic')
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('120s')
            ->colors([
                'primary' => Color::hex('#142E26'),
                'warning' => Color::hex('#BD9151'),
            ])
            ->navigationGroups([
                NavigationGroup::make(fn (): string => __('navigation.groups.inventory')),
                NavigationGroup::make(fn (): string => __('navigation.groups.crm')),
                NavigationGroup::make(fn (): string => __('navigation.groups.operations')),
                NavigationGroup::make(fn (): string => __('navigation.groups.owners'))->collapsed(),
                NavigationGroup::make(fn (): string => __('navigation.groups.finance'))->collapsed(),
                NavigationGroup::make(fn (): string => __('navigation.groups.reports'))->collapsed(),
                NavigationGroup::make(fn (): string => __('navigation.groups.administration'))->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                QuickActionsWidget::class,
                BrokerageOverviewWidget::class,
                PendingPropertiesWidget::class,
                RecentOpenInquiriesWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                // Run before Filament's Authenticate middleware (which has higher priority in authMiddleware) so suspended users are logged out and redirected instead of hitting 403.
                EnsureUserIsActive::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SecurityHeadersMiddleware::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}

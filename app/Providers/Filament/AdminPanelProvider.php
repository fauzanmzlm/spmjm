<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\DashboardProfiling;
use App\Filament\Pages\DashboardSistem;
use App\Filament\Pages\ProfilSaya;
use App\Support\SpmjmMenu;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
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
            ->login(Login::class)
            ->passwordReset(RequestPasswordReset::class)
            ->brandName('SPMJM')
            ->brandLogo(fn (): View => auth()->check()
                ? view('filament.brand')
                : view('filament.login-brand'))
            ->brandLogoHeight('auto')
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (): View => view('filament.topbar-brand'),
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_START,
                fn (): Htmlable|string => auth()->guest()
                    ? view('filament.login-identity')
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::SIMPLE_LAYOUT_END,
                fn (): Htmlable|string => auth()->guest()
                    ? view('filament.login-footer')
                    : '',
            )
            ->databaseNotifications()
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->homeUrl(fn (): ?string => auth()->user()?->isRole('nurse')
                ? ProfilSaya::getUrl()
                : DashboardSistem::getUrl())
            ->colors([
                'primary' => Color::Blue,
                'orange' => Color::Orange,
                'purple' => Color::Purple,
                'cyan' => Color::Cyan,
                'teal' => Color::Teal,
                'rose' => Color::Rose,
            ])
            ->navigationGroups($this->navigationGroups())
            ->navigationItems(SpmjmMenu::placeholderNavigationItems())
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                DashboardSistem::class,
                DashboardProfiling::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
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

    /**
     * @return list<NavigationGroup>
     */
    private function navigationGroups(): array
    {
        return array_map(
            fn (array $group): NavigationGroup => NavigationGroup::make($group['label'])
                ->icon(SpmjmMenu::icon($group['icon'])),
            SpmjmMenu::groups(),
        );
    }
}

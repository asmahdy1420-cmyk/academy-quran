<?php

namespace App\Providers\Filament;

use App\Filament\Academy\AcademyPlugin;
use App\Http\Middleware\AuthenticateForPanel;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetPanelLocale;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Quran\Filament\QuranPlugin;
use Modules\SharedKernel\Filament\NavGroup;
use Modules\SharedKernel\Realtime\EnableBrowserEcho;

/**
 * The academy back office at {slug}.{platform domain}/admin.
 *
 * Filament's own tenancy is not used: ResolveTenant picks the academy from the
 * host before the session user is loaded, exactly as for the API, and runs
 * again on every Livewire request (persistent middleware). The Quran module
 * adds its screens; AcademyPlugin the people, courses, groups and lessons.
 */
final class AcademyPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('academy')
            // Live screens: one socket per page (Reverb, EnableBrowserEcho below) for the bell and any live part, and the helper they share.
            // A self-serve sandbox says so on every page, sign-in included (App\Sandbox).
            ->renderHook(PanelsRenderHook::BODY_START, fn () => view('sandbox.banner'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn () => view('sandbox.login-switch'))
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn () => view('shared::live'))
            // Motion: pages slide in, cards follow, bars fill, numbers count up; none for reduced motion.
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('shared::motion.styles'))
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn () => view('shared::motion.script'))
            // The frame: a side menu with a greeting and a sliding pill, a see-through top bar, page changes as view transitions.
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('shared::chrome.styles'))
            ->renderHook(PanelsRenderHook::SCRIPTS_AFTER, fn () => view('shared::chrome.script'))
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('shared::chrome.greeting'))
            // The menu in its groups, in their order (SharedKernel\Filament\NavGroup), each group's icon beside its name.
            ->navigationGroups(NavGroup::forPanel())
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('shared::chrome.nav-groups'))
            // The zone chip in the start corner: the person's own zone and its time, ticking; opened, the academy's and the device's, and a way to change it.
            ->renderHook(PanelsRenderHook::LAYOUT_END, fn () => view('shared::chrome.zone'))
            ->path('admin')
            // Rattil brand: deep teal, with green for success.
            ->colors(['primary' => Color::hex('#176E73'), 'success' => Color::hex('#158566'), 'gray' => Color::Slate])
            ->font('Cairo')
            ->login()
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->middleware([
                ResolveTenant::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                SetPanelLocale::class,
                EnableBrowserEcho::class,
            ], isPersistent: true)
            ->authMiddleware([AuthenticateForPanel::class], isPersistent: true)
            ->plugins([
                QuranPlugin::make(),
                AcademyPlugin::make(),
            ]);
    }
}

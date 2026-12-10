<?php

namespace Modules\Communication\Providers;

use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Communication\CommunicationService;
use Modules\Communication\Contracts\NotificationLinks;
use Modules\Communication\Contracts\NotificationsApi;
use Modules\Communication\Filament\NotificationBell;
use Modules\Communication\Live\InboxChanged;
use Modules\Communication\Templates\LinkRegistry;
use Modules\Communication\Templates\TemplateRegistry;
use Modules\SharedKernel\Realtime\LiveSignals;

/** Notifications (lite): each person's inbox, in their language, with the bell in every area. */
final class CommunicationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TemplateRegistry::class);
        $this->app->singleton(NotificationsApi::class, CommunicationService::class);
        $this->app->singleton(NotificationLinks::class, LinkRegistry::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'communication');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'communication');

        Route::prefix('api/v1')
            ->middleware(['api', 'tenant', 'locale', 'timezone'])
            ->group(__DIR__.'/../../routes/api.php');

        $this->app->make(LiveSignals::class)->on('inbox', fn (string $userId) => new InboxChanged($userId));
        // The bell, in every panel's top bar.
        Livewire::component('communication.bell', NotificationBell::class);
        FilamentView::registerRenderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => auth()->check() && in_array(Filament::getCurrentPanel()?->getId(), ['academy', 'teach', 'family'], true) ? Blade::render('@livewire(\'communication.bell\')') : '');
    }
}

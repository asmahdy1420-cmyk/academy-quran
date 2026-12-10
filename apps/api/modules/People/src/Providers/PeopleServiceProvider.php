<?php

namespace Modules\People\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\People\Contracts\FamilyView;
use Modules\People\Contracts\PeopleApi;
use Modules\People\Family\SessionFamilyView;
use Modules\People\PeopleService;

/** Lite version of the platform's People module: guardians and students' ages. */
final class PeopleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PeopleApi::class, PeopleService::class);
        $this->app->scoped(FamilyView::class, SessionFamilyView::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
    }
}

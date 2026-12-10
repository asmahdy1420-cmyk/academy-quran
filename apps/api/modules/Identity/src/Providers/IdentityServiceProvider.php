<?php

namespace Modules\Identity\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Authorization\AbilityMatrix;
use Modules\Identity\Contracts\IdentityApi;
use Modules\Identity\Contracts\PersonalChannel;
use Modules\Identity\IdentityService;
use Modules\Identity\Models\PersonalAccessToken;

/** Lite version of the platform's Identity module: users, roles and abilities, signing in. */
final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IdentityApi::class, IdentityService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        AbilityMatrix::register();

        Broadcast::channel(PersonalChannel::PATTERN, fn ($user, string $id) => (string) $user->getAuthIdentifier() === $id);

        Route::prefix('api/v1')->middleware(['api', 'tenant', 'locale', 'timezone'])
            ->group(__DIR__.'/../../routes/api.php');
    }
}

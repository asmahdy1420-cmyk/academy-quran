<?php

namespace Modules\Platform\Providers;

use Filament\Notifications\Notification;
use Illuminate\Support\ServiceProvider;
use Modules\Platform\Ai\DemoSpeechToText;
use Modules\Platform\Ai\ElevenLabsSpeechToText;
use Modules\Platform\Ai\PlatformAcademyAi;
use Modules\Platform\Branding\BrandingService;
use Modules\Platform\Console\CreateAcademyCommand;
use Modules\Platform\Contracts\BrandingApi;
use Modules\Platform\Contracts\TenantDirectory;
use Modules\Platform\Directory\EloquentTenantDirectory;
use Modules\Platform\Plans\PlatformAcademyPlan;
use Modules\SharedKernel\Ai\AcademyAi;
use Modules\SharedKernel\Ai\SpeechToText;
use Modules\SharedKernel\Plans\AcademyPlan;
use Modules\SharedKernel\Plans\FeatureNotInPlan;
use Modules\SharedKernel\Plans\PlanLimitReached;
use Modules\SharedKernel\Tenancy\TenantResolver;

/**
 * Lite version of the platform's Platform module: the academies (tenants)
 * and how they are found, the plan each is on, its AI switches and speech to
 * text, and its branding.
 */
final class PlatformServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/platform.php', 'platform');

        $this->app->singleton(TenantDirectory::class, EloquentTenantDirectory::class);
        $this->app->alias(TenantDirectory::class, TenantResolver::class);
        $this->app->scoped(BrandingService::class);
        $this->app->alias(BrandingService::class, BrandingApi::class);
        $this->app->scoped(PlatformAcademyPlan::class);
        $this->app->alias(PlatformAcademyPlan::class, AcademyPlan::class);
        $this->app->scoped(PlatformAcademyAi::class);
        $this->app->alias(PlatformAcademyAi::class, AcademyAi::class);
        $this->app->bind(SpeechToText::class, fn () => PlatformAcademyAi::demo() ? new DemoSpeechToText : new ElevenLabsSpeechToText);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'platform');

        if ($this->app->runningInConsole()) {
            $this->commands([CreateAcademyCommand::class]);
        }

        // On any panel screen, something the plan stops says why instead of failing the page.
        \Livewire\on('exception', function ($component, $e, $stopPropagation): void {
            if ($e instanceof PlanLimitReached || $e instanceof FeatureNotInPlan) {
                Notification::make()->danger()->title(__('platform::plans.stopped'))->body($e->getMessage())->persistent()->send();
                $stopPropagation();
            }
        });
    }
}

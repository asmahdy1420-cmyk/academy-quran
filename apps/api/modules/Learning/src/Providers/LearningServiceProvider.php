<?php

namespace Modules\Learning\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Modules\Communication\Contracts\NotificationLinks;
use Modules\Communication\Contracts\NotificationsApi;
use Modules\Learning\Contracts\Events\HomeworkAssigned;
use Modules\Learning\Contracts\Events\HomeworkReviewed;
use Modules\Learning\Contracts\Events\HomeworkSubmitted;
use Modules\Learning\Contracts\Events\NodeMastered;
use Modules\Learning\Contracts\Events\SessionReportOverdue;
use Modules\Learning\Contracts\Events\SessionReportSubmitted;
use Modules\Learning\Contracts\JourneyQuran;
use Modules\Learning\Contracts\LearningApi;
use Modules\Learning\Contracts\LearningQuran;
use Modules\Learning\Contracts\NoJourneyQuran;
use Modules\Learning\Contracts\NoLearningQuran;
use Modules\Learning\Filament\Teacher\HomeworkToMark;
use Modules\Learning\Filament\Teacher\WriteReport;
use Modules\Learning\Http\Web\SubmissionFileController;
use Modules\Learning\LearningService;
use Modules\Learning\Listeners\OpenReportWhenSessionCloses;
use Modules\Learning\Listeners\SendLearningNotifications;
use Modules\Learning\Live\HomeworkChanged;
use Modules\Scheduling\Contracts\Events\SessionFinalized;
use Modules\SharedKernel\Plans\Limit;
use Modules\SharedKernel\Plans\UsageMeters;
use Modules\SharedKernel\Realtime\LiveSignals;

/**
 * Reports, homework and progress on the roadmap (lite: the platform's
 * Learning without games, digests, voice drafts or materials).
 */
final class LearningServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LearningApi::class, LearningService::class);
        // Reports, homework and the journey ask nothing of the Quran until the Quran module binds its own.
        $this->app->bindIf(LearningQuran::class, NoLearningQuran::class);
        $this->app->bindIf(JourneyQuran::class, NoJourneyQuran::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'learning');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'learning');
        // The plan's storage counts the handed-in homework (recordings and files) kept for the academy.
        $this->app->make(UsageMeters::class)->add(Limit::StorageMb, fn () => (int) DB::table('homework_submissions')->sum('size'));

        Route::prefix('api/v1')
            ->middleware(['api', 'tenant', 'locale', 'timezone'])
            ->group(__DIR__.'/../../routes/api.php');
        // Files handed in, for the panels (session sign-in); the apps use the API route.
        Route::middleware(['web', 'tenant'])->get('learning/files/{submission}', SubmissionFileController::class)->name('learning.files');

        Event::listen(SessionFinalized::class, OpenReportWhenSessionCloses::class);

        SendLearningNotifications::templates($this->app->make(NotificationsApi::class));
        $links = $this->app->make(NotificationLinks::class);
        $links->register('write_report', fn (array $a, string $panel) => $panel === 'teach' ? WriteReport::getUrl(['report' => $a['id']], panel: 'teach') : null);
        $links->register('homework_to_mark', fn (array $a, string $panel) => $panel === 'teach' ? HomeworkToMark::getUrl(panel: 'teach') : null);
        Event::listen(SessionReportSubmitted::class, [SendLearningNotifications::class, 'reportSubmitted']);
        Event::listen(HomeworkAssigned::class, [SendLearningNotifications::class, 'homeworkAssigned']);
        Event::listen(HomeworkReviewed::class, [SendLearningNotifications::class, 'homeworkReviewed']);
        Event::listen(NodeMastered::class, [SendLearningNotifications::class, 'nodeMastered']);
        Event::listen(HomeworkSubmitted::class, [SendLearningNotifications::class, 'homeworkSubmitted']);
        Event::listen(SessionReportOverdue::class, [SendLearningNotifications::class, 'reportOverdue']);

        // Homework pages refresh when homework changes (the homework triggers raise "homework:{person}").
        $this->app->make(LiveSignals::class)->on('homework', fn (string $userId) => new HomeworkChanged($userId));
    }
}

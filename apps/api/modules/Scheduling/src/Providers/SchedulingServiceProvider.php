<?php

namespace Modules\Scheduling\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Scheduling\AssessmentService;
use Modules\Scheduling\AttendanceService;
use Modules\Scheduling\Console\SweepLessonsCommand;
use Modules\Scheduling\Contracts\AssessmentLessons;
use Modules\Scheduling\Contracts\AttendanceApi;

/** Lessons on the calendar, groups and attendance (lite: no billing, shifts or policies). */
final class SchedulingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AttendanceApi::class, AttendanceService::class);
        $this->app->bind(AssessmentLessons::class, AssessmentService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'scheduling');

        if ($this->app->runningInConsole()) {
            $this->commands([SweepLessonsCommand::class]);
        }
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('lessons:sweep')->everyMinute()->withoutOverlapping()->onOneServer();
        });
    }
}

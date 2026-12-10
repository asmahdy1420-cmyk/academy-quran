<?php

namespace Modules\Classroom\Providers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Modules\Classroom\Authorization\ClassroomAccess;
use Modules\Classroom\Contracts\ClassPage;
use Modules\Classroom\Http\ClassPageViewers;
use Modules\Communication\Contracts\NotificationLinks;
use Modules\Platform\Contracts\TenantDirectory;
use Modules\Scheduling\Contracts\AttendanceApi;
use Modules\SharedKernel\Tenancy\TenantContext;

/**
 * The class page (lite): each lesson's page on the academy's host, with the
 * plan and the shared mushaf beside the teacher's own meeting link, which it
 * opens and records the join of.
 */
final class ClassroomServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/classroom.php', 'classroom');
        $this->app->singleton(ClassPage::class, ClassPageViewers::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'classroom');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'classroom');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        // "Join now" and reminders carry each person's own signed link to the class page.
        $this->app->make(NotificationLinks::class)->registerPersonal('session', function (array $action, string $userId) {
            $id = (string) ($action['id'] ?? '');
            $lesson = Str::isUuid($id) ? $this->app->make(AttendanceApi::class)->lesson($id) : null;
            if ($lesson === null) {
                return null;
            }
            $path = URL::temporarySignedRoute('classroom.page', $lesson->endsAt->addMinutes(30), ['session' => $lesson->id, 'u' => $userId], absolute: false);

            return $this->app->make(TenantDirectory::class)->baseUrl($this->app->make(TenantContext::class)->require()).$path;
        });

        // The lesson's own channel, which only those with a seat in the lesson may hear.
        Broadcast::channel(ClassPageViewers::CHANNEL, function (Authenticatable $user, string $session): bool {
            $lesson = $this->app->make(AttendanceApi::class)->lesson($session);

            return $lesson !== null && $this->app->make(ClassroomAccess::class)->seatFor((string) $user->getAuthIdentifier(), $lesson) !== null;
        });
    }
}

<?php

namespace Modules\Scheduling\Console;

use Illuminate\Console\Command;
use Modules\Platform\Models\Academy;
use Modules\Scheduling\Actions\ApplyAttendanceDeadlines;
use Modules\SharedKernel\Tenancy\TenantContext;

/** Every academy's lessons past their end and still open: decided from the joins (ApplyAttendanceDeadlines). */
final class SweepLessonsCommand extends Command
{
    protected $signature = 'lessons:sweep';

    protected $description = 'Close lessons past their end from the joins the class page recorded';

    public function handle(TenantContext $tenants): int
    {
        foreach (Academy::query()->where('status', 'active')->get() as $academy) {
            $tenants->run($academy->toTenantRef(), fn () => app(ApplyAttendanceDeadlines::class)->handle());
        }

        return self::SUCCESS;
    }
}

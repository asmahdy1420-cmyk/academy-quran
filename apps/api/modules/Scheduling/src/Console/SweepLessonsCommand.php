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
        // A sandbox still in the pool is skipped: it may be being filled, its lessons held one by one (DemoAcademySeeder);
        // so is any academy the demo is being filled into (the fixed demo, rebuilt on deploy), until it is done.
        $academies = Academy::query()->where('status', 'active')
            ->where(fn ($q) => $q->where('is_sandbox', false)->orWhereNotNull('sandbox_claimed_at'))
            ->whereRaw("coalesce(settings->>'demo_filling', '') = ''")->get();
        foreach ($academies as $academy) {
            $tenants->run($academy->toTenantRef(), fn () => app(ApplyAttendanceDeadlines::class)->handle());
        }

        return self::SUCCESS;
    }
}

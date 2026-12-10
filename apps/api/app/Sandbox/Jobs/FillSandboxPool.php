<?php

namespace App\Sandbox\Jobs;

use App\Sandbox\Actions\SeedSandbox;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Platform\Models\Academy;

/** Seeds sandboxes until sandbox.pool_size fresh ones wait to be claimed. One at a time across workers. */
final class FillSandboxPool implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $timeout = 600;

    public int $tries = 1;

    public int $uniqueFor = 600;

    public function handle(SeedSandbox $seed): void
    {
        $size = max(0, (int) config('sandbox.pool_size', 0));
        while (self::waiting() < $size) {
            $seed->handle();
        }
    }

    public static function waiting(): int
    {
        return Academy::query()->where('is_sandbox', true)->whereNull('sandbox_claimed_at')
            ->where('created_at', '>=', CarbonImmutable::now()->subHours((int) config('sandbox.pool_max_age_hours', 6)))->count();
    }
}

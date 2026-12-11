<?php

namespace App\Sandbox\Jobs;

use App\Sandbox\Actions\SeedSandbox;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Platform\Models\Academy;

/**
 * Seeds sandboxes until sandbox.pool_size fresh ones wait to be claimed, on the sandbox connection's "sandbox-pool"
 * queue (after the visitors' emails). At most one waits on the queue; it seeds for up to a few minutes, then hands the
 * rest to a new one, so no run outlives the queue's reservation.
 */
final class FillSandboxPool implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /** Seconds one run seeds for before leaving the rest to the next. */
    private const BUDGET = 150;

    public int $timeout = 240;

    public int $tries = 1;

    public int $uniqueFor = 600;

    public function __construct()
    {
        $this->onConnection('sandbox');
        $this->onQueue('sandbox-pool');
    }

    public function handle(SeedSandbox $seed): void
    {
        $size = max(0, (int) config('sandbox.pool_size', 0));
        $started = microtime(true);
        while (self::waiting() < $size) {
            if (microtime(true) - $started > self::BUDGET) {
                self::dispatch();

                return;
            }
            $seed->handle();
        }
    }

    public static function waiting(): int
    {
        return Academy::query()->where('is_sandbox', true)->whereNull('sandbox_claimed_at')
            ->where('created_at', '>=', CarbonImmutable::now()->subHours((int) config('sandbox.pool_max_age_hours', 6)))->count();
    }
}

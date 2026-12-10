<?php

namespace App\Console\Commands;

use App\Sandbox\Actions\PurgeSandbox;
use App\Sandbox\Sandboxes;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Platform\Models\Academy;
use Throwable;

/** Hourly (routes/console.php): deletes sandboxes nobody used for sandbox.ttl_hours, and stale ones still waiting in the pool. */
final class PruneSandboxes extends Command
{
    protected $signature = 'sandbox:prune';

    protected $description = 'Delete expired sandbox academies with all their data and files.';

    public function handle(PurgeSandbox $purge): int
    {
        $now = CarbonImmutable::now();
        $expired = $now->subHours(Sandboxes::ttlHours());
        $stale = $now->subHours((int) config('sandbox.pool_max_age_hours', 6));

        $academies = Academy::query()->where('is_sandbox', true)
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->whereNotNull('sandbox_claimed_at')->where(fn (Builder $q) => $q
                    ->where('sandbox_last_access_at', '<', $expired)
                    ->orWhere(fn (Builder $q) => $q->whereNull('sandbox_last_access_at')->where('sandbox_claimed_at', '<', $expired))))
                ->orWhere(fn (Builder $q) => $q->whereNull('sandbox_claimed_at')->where('created_at', '<', $stale)))
            ->orderBy('created_at')->get();

        $failed = 0;
        foreach ($academies as $academy) {
            try {
                $purge->handle($academy);
                $this->line("Deleted sandbox {$academy->slug}");
            } catch (Throwable $e) {
                $failed++;
                report($e);
                $this->error("Could not delete sandbox {$academy->slug}: {$e->getMessage()}");
            }
        }
        $this->info("Deleted {$academies->count()} sandbox(es)".($failed ? ", {$failed} failed" : '').'.');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}

<?php

namespace App\Console\Commands;

use App\Sandbox\Actions\PurgeSandbox;
use App\Sandbox\EmailClaims;
use App\Sandbox\Sandboxes;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Modules\Platform\Models\Academy;
use Throwable;

/**
 * Hourly (routes/console.php): deletes sandboxes handed out more than sandbox.ttl_hours ago and stale ones still waiting
 * in the pool, and gives up email requests whose job never finished (EmailClaims::releaseStale). The email claims of
 * sandboxes deleted here stay: an address gets one sandbox, ever.
 */
final class PruneSandboxes extends Command
{
    protected $signature = 'sandbox:prune';

    protected $description = 'Delete expired sandbox academies with all their data and files.';

    public function handle(PurgeSandbox $purge, EmailClaims $claims): int
    {
        $now = CarbonImmutable::now();
        $expired = $now->subHours(Sandboxes::ttlHours());
        $stale = $now->subHours((int) config('sandbox.pool_max_age_hours', 6));

        $academies = Academy::query()->where('is_sandbox', true)
            ->where(fn (Builder $q) => $q
                ->where('sandbox_claimed_at', '<=', $expired)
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
        if (($released = $claims->releaseStale()) > 0) {
            $this->line("Gave up {$released} email request(s) that never finished.");
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}

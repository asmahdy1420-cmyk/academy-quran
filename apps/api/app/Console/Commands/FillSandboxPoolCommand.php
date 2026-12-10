<?php

namespace App\Console\Commands;

use App\Sandbox\Jobs\FillSandboxPool;
use Illuminate\Console\Command;

/** Keeps sandbox.pool_size ready-made sandboxes waiting (scheduled; --now seeds them here instead of on the queue). */
final class FillSandboxPoolCommand extends Command
{
    protected $signature = 'sandbox:pool {--now : Seed here, not on the queue}';

    protected $description = 'Fill the pool of ready-made sandbox academies.';

    public function handle(): int
    {
        if ((int) config('sandbox.pool_size', 0) <= 0 || ! config('sandbox.enabled')) {
            return self::SUCCESS;
        }
        $this->option('now') ? FillSandboxPool::dispatchSync() : FillSandboxPool::dispatch();
        $this->info('Waiting: '.FillSandboxPool::waiting());

        return self::SUCCESS;
    }
}

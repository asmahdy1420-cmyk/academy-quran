<?php

namespace App\Sandbox\Jobs;

use App\Mail\SandboxAccessMail;
use App\Sandbox\Actions\ClaimSandbox;
use App\Sandbox\Actions\PurgeSandbox;
use App\Sandbox\EmailClaims;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Platform\Models\Academy;
use Modules\SharedKernel\Tenancy\TenantContext;
use Throwable;

/**
 * One visitor's request (POST /api/v1/public/sandbox), done in the background: take a sandbox (from the pool, else seed
 * one), hand it out (passwords, access token, encrypted contact) and email it, at platform level (no academy).
 *
 * Idempotent per claim: a claim already sent is left alone; a retry reuses the sandbox it took (new passwords and token,
 * so only the email that went out works). Retried with backoff; given up, the claim is released (the address may ask
 * again), the sandbox taken for it deleted, and the failure reported. The payload (the address) is encrypted on the queue.
 */
final class SendSandboxAccess implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 4;

    public int $timeout = 240;

    public function __construct(
        public readonly int $claimId,
        public readonly string $email,
        public readonly ?string $name,
        public readonly string $lang,
        public readonly ?string $timezone = null,
    ) {
        $this->onConnection('sandbox');
        $this->onQueue((string) config('sandbox.queue', 'sandbox'));
    }

    /** @return list<int> seconds before each retry */
    public function backoff(): array
    {
        return [10, 30, 90];
    }

    public function handle(EmailClaims $claims, ClaimSandbox $sandboxes, TenantContext $tenants): void
    {
        $tenants->clear();
        $claim = $claims->find($this->claimId);
        if ($claim === null || $claim->status === EmailClaims::SENT) {
            return;
        }
        $claims->attempted($this->claimId);
        $started = microtime(true);

        $academy = $claim->sandbox_id !== null
            ? Academy::query()->where('is_sandbox', true)->find($claim->sandbox_id)
            : null;
        if ($academy === null) {
            $academy = $sandboxes->take();
            $claims->attach($this->claimId, (string) $academy->id);
        }

        $sandbox = $sandboxes->handOut($academy, ['name' => $this->name, 'email' => $this->email, 'lang' => $this->lang]);
        $tenants->clear();

        Mail::to($this->email, $this->name)->send(new SandboxAccessMail($sandbox, $this->name, (string) config('sandbox.landing_url'), $this->timezone));
        $claims->sent($this->claimId);

        Log::info('Sandbox emailed.', ['claim' => $this->claimId, 'slug' => $sandbox['academy']['slug'], 'source' => $sandbox['source'],
            'attempt' => $this->attempts(), 'seconds' => round(microtime(true) - $started, 2)]);
    }

    public function failed(?Throwable $e): void
    {
        $claims = app(EmailClaims::class);
        $claim = $claims->find($this->claimId);
        if ($claim !== null && $claim->status !== EmailClaims::SENT) {
            if ($claim->sandbox_id !== null && ($academy = Academy::query()->where('is_sandbox', true)->find($claim->sandbox_id)) !== null) {
                try {
                    app(PurgeSandbox::class)->handle($academy);
                } catch (Throwable $purge) {
                    report($purge);
                }
            }
            $claims->release($this->claimId);
        }
        Log::error('Sandbox email given up: the address may ask again.', ['claim' => $this->claimId, 'error' => $e?->getMessage()]);
        if ($e !== null) {
            report($e);
        }
    }
}

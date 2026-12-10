<?php

namespace App\Sandbox;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Modules\Platform\Contracts\TenantDirectory;
use Modules\Platform\Models\Academy;
use Modules\SharedKernel\Tenancy\TenantContext;
use Modules\SharedKernel\Tenancy\TenantRef;

/**
 * What the app asks about sandboxes: is this academy one, has it expired, note that someone used it, where it lives.
 * Scoped: an academy is read once a request (the primary key, like ResolveTenant's own lookup).
 */
final class Sandboxes
{
    /** @var array<string, ?SandboxState> */
    private array $states = [];

    public function __construct(
        private readonly TenantContext $tenants,
        private readonly TenantDirectory $directory,
    ) {}

    /** The academy's sandbox state, or null when it is not a sandbox ($fresh: read it again, as each request does first). */
    public function state(string $academyId, bool $fresh = false): ?SandboxState
    {
        if ($fresh || ! array_key_exists($academyId, $this->states)) {
            $row = Academy::query()->whereKey($academyId)->where('is_sandbox', true)->first(['id', 'sandbox_claimed_at', 'sandbox_last_access_at']);
            $this->states[$academyId] = $row === null ? null : new SandboxState($row->sandbox_claimed_at, $row->sandbox_last_access_at);
        }

        return $this->states[$academyId];
    }

    /** Whether the academy the request or job runs for is a sandbox. */
    public function current(): bool
    {
        $id = $this->tenants->id();

        return $id !== null && $this->state($id) !== null;
    }

    /** A signed-in request reached the sandbox: its clock starts again (written at most once every touch_every seconds). */
    public function touch(string $academyId): void
    {
        if (! Cache::add('sandbox:touched:'.$academyId, true, (int) config('sandbox.touch_every', 60))) {
            return;
        }
        $now = CarbonImmutable::now();
        Academy::query()->whereKey($academyId)->where('is_sandbox', true)->update(['sandbox_last_access_at' => $now]);
        unset($this->states[$academyId]);
    }

    /** Sandboxes handed out and not expired. */
    public function live(): int
    {
        return Academy::query()->where('is_sandbox', true)->whereNotNull('sandbox_claimed_at')
            ->where('sandbox_last_access_at', '>=', CarbonImmutable::now()->subHours(self::ttlHours()))->count();
    }

    /** A host that names a sandbox ({prefix}…{.platform.domain}), whether or not it is still there. */
    public function isSandboxHost(string $host): bool
    {
        $host = strtolower(preg_replace('/:\d+$/', '', trim($host)) ?? '');
        $suffix = '.'.strtolower((string) config('platform.domain'));

        return str_ends_with($host, $suffix) && str_starts_with($host, (string) config('sandbox.slug_prefix', 'try-'));
    }

    public function baseUrl(TenantRef $tenant): string
    {
        return $this->directory->baseUrl($tenant);
    }

    public function landingUrl(): string
    {
        return (string) config('sandbox.landing_url');
    }

    public static function ttlHours(): int
    {
        return max(1, (int) config('sandbox.ttl_hours', 24));
    }

    /** The ttl as people read it: Arabic-Indic digits in Arabic. */
    public static function hoursLabel(): string
    {
        $hours = (string) self::ttlHours();

        return app()->getLocale() === 'ar' ? strtr($hours, ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩']) : $hours;
    }

    public function forget(string $academyId): void
    {
        unset($this->states[$academyId]);
    }
}

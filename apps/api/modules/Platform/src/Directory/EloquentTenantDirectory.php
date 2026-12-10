<?php

namespace Modules\Platform\Directory;

use Modules\Platform\Contracts\TenantDirectory;
use Modules\Platform\Enums\AcademyStatus;
use Modules\Platform\Models\Academy;
use Modules\SharedKernel\Tenancy\TenantRef;

/** Finds academies by id, slug or host ({slug}.<platform.domain>). */
final class EloquentTenantDirectory implements TenantDirectory
{
    public function byId(string $id): ?TenantRef
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            return null;
        }

        return Academy::query()->find($id)?->toTenantRef();
    }

    public function bySlug(string $slug): ?TenantRef
    {
        return Academy::query()->where('slug', $slug)->first()?->toTenantRef();
    }

    public function baseUrl(TenantRef $tenant): string
    {
        $app = parse_url((string) config('app.url')) ?: [];
        if (config('platform.dev_academy') === $tenant->slug || config('platform.home_academy') === $tenant->slug) {
            return rtrim((string) config('app.url'), '/');
        }
        $port = isset($app['port']) ? ':'.$app['port'] : '';

        return ($app['scheme'] ?? 'https').'://'.$tenant->slug.'.'.config('platform.domain').$port;
    }

    public function byHost(string $host): ?TenantRef
    {
        $host = strtolower(preg_replace('/:\d+$/', '', trim($host)) ?? '');
        $suffix = '.'.strtolower((string) config('platform.domain'));
        if ($host === '' || ! str_ends_with($host, $suffix)) {
            return null;
        }
        $slug = substr($host, 0, -strlen($suffix));

        return str_contains($slug, '.') ? null : $this->bySlug($slug);
    }

    public function active(): array
    {
        return Academy::query()->where('status', AcademyStatus::Active->value)->orderBy('created_at')->get()
            ->map(fn (Academy $academy) => $academy->toTenantRef())->all();
    }
}

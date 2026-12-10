<?php

namespace Modules\Platform\Branding;

use Illuminate\Support\Facades\Storage;
use Modules\Platform\Contracts\BrandingApi;
use Modules\Platform\Contracts\DTOs\Branding;
use Modules\Platform\Models\Academy;
use Modules\SharedKernel\Tenancy\TenantContext;

/** The academy's name, colour and logo (academies.settings), for the certificate page and the apps. */
final class BrandingService implements BrandingApi
{
    public const PRIMARY = '#0F4C5C';

    private ?Branding $current = null;

    public function __construct(private readonly TenantContext $tenants) {}

    public function current(): Branding
    {
        return $this->current ??= $this->build();
    }

    public function forget(): void
    {
        $this->current = null;
    }

    private function build(): Branding
    {
        $tenant = $this->tenants->require();
        $settings = (array) Academy::query()->whereKey($tenant->id)->value('settings');
        if (is_string($settings[0] ?? null)) {
            $settings = (array) json_decode($settings[0], true);
        }
        $logo = $settings['logo_path'] ?? null;

        return new Branding(
            nameAr: $tenant->nameAr,
            nameEn: $tenant->nameEn,
            tokens: ['primary' => $settings['primary'] ?? self::PRIMARY, 'accent' => $settings['accent'] ?? '#158566'],
            radii: [],
            fontsUrl: 'https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap',
            logoUrl: is_string($logo) ? Storage::disk('public')->url($logo) : null,
            faviconUrl: null,
            templateRef: null,
            templateName: null,
            modified: false,
        );
    }
}

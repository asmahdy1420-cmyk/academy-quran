<?php

namespace Modules\Platform\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Platform\Database\Factories\AcademyFactory;
use Modules\Platform\Enums\AcademyStatus;
use Modules\SharedKernel\Tenancy\TenantRef;

/**
 * An academy (tenant). Read and written through the platform connection
 * (BYPASSRLS): the academy is found before the tenant is known.
 */
final class Academy extends Model
{
    use HasFactory;
    use HasUuids;

    protected $connection = 'pgsql_platform';

    protected $guarded = [];

    protected $attributes = [
        'settings' => '{}',
        'is_sandbox' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => AcademyStatus::class,
            'settings' => 'array',
            'is_sandbox' => 'boolean',
            'sandbox_claimed_at' => 'immutable_datetime',
            'sandbox_last_access_at' => 'immutable_datetime',
            'sandbox_contact' => 'encrypted:array',
        ];
    }

    public function toTenantRef(): TenantRef
    {
        return new TenantRef(
            id: $this->id,
            slug: $this->slug,
            nameAr: $this->name_ar,
            nameEn: $this->name_en,
            defaultTimezone: $this->default_timezone,
            defaultLocale: $this->default_locale,
            active: $this->status === AcademyStatus::Active,
            timeFormat: (string) ($this->time_format ?? 'h12'),
        );
    }

    protected static function newFactory(): AcademyFactory
    {
        return AcademyFactory::new();
    }
}

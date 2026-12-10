<?php

namespace Modules\Identity\Http\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\SharedKernel\Plans\AcademyPlan;
use Modules\SharedKernel\Tenancy\TenantContext;
use Modules\SharedKernel\Time\TimeFormat;
use Modules\SharedKernel\Time\Timezones;
use Modules\SharedKernel\Time\ViewerClock;
use Modules\SharedKernel\Time\ViewerTimezone;

/**
 * The signed-in person, as the platform's GET /me gives it (the fields the portal and the app read).
 *
 * @mixin User
 */
final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $academy = app(TenantContext::class)->current();
        $viewer = app(ViewerTimezone::class);
        $modules = $academy === null ? [] : array_map(fn ($f) => $f->value, app(AcademyPlan::class)->modules());

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone_e164,
            'username' => $this->username,
            'can_change_contact' => false,
            'locale' => $this->locale,
            'timezone' => $this->timezone,
            'display_timezone' => $viewer->effective(),
            'timezone_label' => Timezones::label($viewer->effective()),
            'timezone_mismatch' => $viewer->mismatch(),
            'time_format' => (TimeFormat::of(data_get($this->resource, 'time_format')) ?? app(ViewerClock::class)->academy())->value,
            'time_format_choice' => TimeFormat::of(data_get($this->resource, 'time_format'))?->value,
            'zone_chip' => false,
            'roles' => array_map(fn (Role $r) => $r->value, $this->roles()),
            'plan_features' => $modules,
            'modules' => $modules,
            'academy' => $academy === null ? null : [
                'id' => $academy->id,
                'slug' => $academy->slug,
                'name_ar' => $academy->nameAr,
                'name_en' => $academy->nameEn,
                'default_timezone' => $academy->defaultTimezone,
                'timezone_label' => Timezones::label($academy->defaultTimezone),
                'time_format' => (TimeFormat::of($academy->timeFormat) ?? TimeFormat::DEFAULT)->value,
            ],
        ];
    }
}

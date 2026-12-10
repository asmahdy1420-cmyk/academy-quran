<?php

namespace Modules\Platform\Ai;

use Modules\Platform\Models\AiSettings;
use Modules\Platform\Models\AiUsage;
use Modules\SharedKernel\Ai\AcademyAi;
use Modules\SharedKernel\Ai\AiFailed;
use Modules\SharedKernel\Ai\AiFeature;
use Modules\SharedKernel\Ai\Capabilities;
use Modules\SharedKernel\Plans\AcademyPlan;
use Modules\SharedKernel\Plans\Feature;
use Modules\SharedKernel\Tenancy\TenantContext;

/** Whether an AI helper may run for the academy now: on in its plan and its settings, and set up on the server. */
final class PlatformAcademyAi implements AcademyAi
{
    public function __construct(
        private readonly AcademyPlan $plan,
        private readonly TenantContext $tenants,
    ) {}

    public function on(AiFeature|string $capability): bool
    {
        return $this->why($capability) === null;
    }

    public function require(AiFeature|string $capability): void
    {
        $why = $this->why($capability);
        if ($why !== null) {
            throw new AiFailed($why);
        }
    }

    public function why(AiFeature|string $capability): ?string
    {
        $known = app(Capabilities::class)->get($capability);
        if ($known === null || config('platform.ai.driver') === 'off' || $this->tenants->id() === null || ! $this->plan->has(Feature::Ai)) {
            return 'off';
        }
        if (! AiSettings::current()->isOn($known)) {
            return 'off';
        }
        if (! self::configured()) {
            return 'not_configured';
        }
        if (AiUsage::today() >= (int) config('platform.ai.daily_cap', 500)) {
            return 'limit';
        }

        return null;
    }

    public static function configured(): bool
    {
        return self::demo() || filled(config('platform.ai.speech.key'));
    }

    public static function demo(): bool
    {
        return config('platform.ai.driver') === 'demo' && ! app()->isProduction();
    }
}

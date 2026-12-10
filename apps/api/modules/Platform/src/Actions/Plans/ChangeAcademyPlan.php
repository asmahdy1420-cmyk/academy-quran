<?php

namespace Modules\Platform\Actions\Plans;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Platform\Models\Academy;
use Modules\Platform\Models\SaasPlan;
use Modules\Platform\Models\SaasSubscription;
use Modules\Platform\Plans\PlatformAcademyPlan;
use Modules\SharedKernel\Plans\Feature;
use Modules\SharedKernel\Plans\Limit;

/** Puts an academy on a plan: the current subscription ends, a new one starts (history is kept). */
final class ChangeAcademyPlan
{
    public function __construct(private readonly PlatformAcademyPlan $plans) {}

    public function handle(string $academyId, string $planId, string $reason, array $limits = [], array $featuresOn = [], array $featuresOff = []): SaasSubscription
    {
        $features = array_column(Feature::cases(), 'value');
        Validator::make(['reason' => trim($reason), 'plan' => $planId, 'on' => $featuresOn, 'off' => $featuresOff], [
            'reason' => ['required', 'string', 'min:5', 'max:300'],
            'plan' => ['required', 'uuid'],
            'on' => ['array'], 'on.*' => [Rule::in($features)],
            'off' => ['array'], 'off.*' => [Rule::in($features)],
        ])->validate();
        $limits = array_intersect_key($limits, array_flip(array_column(Limit::cases(), 'value')));

        $subscription = DB::connection('pgsql_platform')->transaction(function () use ($academyId, $planId, $reason, $limits, $featuresOn, $featuresOff) {
            $academy = Academy::query()->lockForUpdate()->findOrFail($academyId);
            $plan = SaasPlan::query()->findOrFail($planId);
            $now = CarbonImmutable::now();
            SaasSubscription::query()->where('academy_id', $academy->id)->whereNull('ended_at')->update(['ended_at' => $now]);

            return SaasSubscription::query()->create([
                'academy_id' => $academy->id, 'plan_id' => $plan->id, 'limits' => (object) $limits,
                'features_on' => array_values(array_unique($featuresOn)), 'features_off' => array_values(array_diff(array_unique($featuresOff), $featuresOn)),
                'reason' => trim($reason), 'started_at' => $now,
            ]);
        });
        $this->plans->forget();

        return $subscription;
    }
}

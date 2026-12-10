<?php

namespace Modules\Quran\Filament\Family;

use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Modules\Enrollment\Contracts\EnrollmentApi;
use Modules\People\Contracts\LearnerStage;
use Modules\Quran\Http\V1\Resources\HifzPresenter;
use Modules\Quran\Http\V1\Resources\ProgramPresenter;
use Modules\Quran\Programs\Plans;
use Modules\Quran\Support\QuranArea;

/** Home: where the learner has reached in each Quran plan, what the next lesson brings, and today's review. */
final class QuranHomeWidget extends Widget
{
    protected string $view = 'quran::filament.family.home';

    protected static ?int $sort = 15;

    protected int|string|array $columnSpan = 'full';

    /** Drawn with the page: no placeholder that jumps, no extra request. */
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return FamilyHifz::canAccess();
    }

    /** @return array{kids: bool, plans: list<array<string, mixed>>, wird: ?array<string, mixed>} */
    public function data(): array
    {
        $learner = FamilyQuran::learner();
        $plans = app(Plans::class);
        $present = app(ProgramPresenter::class);
        $area = app(QuranArea::class);
        $now = CarbonImmutable::now();
        $list = [];
        foreach (app(EnrollmentApi::class)->forStudent($learner->id) as $course) {
            $plan = $area->isQuranSubject($course->subjectId) ? $plans->forEnrollment($course->id) : null;
            if ($plan !== null) {
                $list[] = $present->plan($plan, $plans->portion($plan), $plans->frozen($plan));
            }
        }
        $hifz = app(HifzPresenter::class);

        return [
            'kids' => FamilyQuran::stage() === LearnerStage::Kids,
            'plans' => $list,
            'wird' => $hifz->map($learner->id, $now)['pages_total'] > 0 ? $hifz->wird($learner->id, $now) : null,
        ];
    }
}

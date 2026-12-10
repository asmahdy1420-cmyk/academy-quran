<?php

namespace App\Filament\Family;

use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Modules\People\Contracts\FamilyView;
use Modules\Scheduling\Contracts\AttendanceApi;
use Modules\Scheduling\Contracts\DTOs\LearnerLesson;
use Modules\Scheduling\Contracts\DTOs\LessonCard;
use Modules\SharedKernel\Time\Clock;
use Modules\SharedKernel\Time\ViewerTimezone;

/** The home's first card: the learner's next three lessons, on the viewer's clock, the one under way marked. */
final class NextLessonsWidget extends Widget
{
    protected string $view = 'family.next-lessons';

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    /** Drawn with the page: no placeholder that jumps, no extra request. */
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->check();
    }

    /** @return list<array{id: string, day: string, time: string, teacher: string, subject: string, today: bool, live: bool}> */
    public function lessons(): array
    {
        $learner = app(FamilyView::class)->current((string) auth()->id());
        if ($learner === null) {
            return [];
        }
        $now = CarbonImmutable::now();
        $tz = app(ViewerTimezone::class)->effective();
        $locale = app()->getLocale();
        $attendance = app(AttendanceApi::class);
        $open = array_filter($attendance->lessonsOfStudent($learner->id, $now->subHours(2), $now->addWeeks(2)),
            fn (LearnerLesson $l) => in_array($l->status, ['scheduled', 'in_progress'], true) && $l->endsAt?->greaterThan($now));
        $cards = array_filter(array_map(fn (LearnerLesson $l) => $attendance->lesson($l->id), array_slice(array_values($open), 0, 3)));

        return array_map(fn (LessonCard $l) => [
            'id' => $l->id,
            'day' => $l->startsAt->setTimezone($tz)->locale($locale)->translatedFormat(Clock::pattern('l j F')),
            'time' => $l->startsAt->setTimezone($tz)->locale($locale)->translatedFormat(Clock::pattern('H:i')),
            'teacher' => $l->teacherName,
            'subject' => $l->subject($locale),
            'today' => $l->startsAt->setTimezone($tz)->isSameDay($now->setTimezone($tz)),
            'live' => $l->startsAt->lessThanOrEqualTo($now),
        ], array_values($cards));
    }
}

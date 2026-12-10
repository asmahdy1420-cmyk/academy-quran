<?php

namespace Modules\Scheduling\Support;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** Weekly times on a wall clock ("Tuesdays at 18:00 in Cairo") turned into the lessons' starts. */
final class WeeklyTimes
{
    /**
     * @param  list<array{weekday: int, start: string}>  $times  ISO weekday (1 Monday … 7 Sunday) and "H:i"
     * @return list<CarbonImmutable> in order, from the day after $from, for $weeks weeks
     */
    public static function starts(array $times, string $timezone, CarbonImmutable $from, int $weeks): array
    {
        self::check($times);
        $day = $from->setTimezone($timezone)->startOfDay()->addDay();
        $end = $day->addWeeks($weeks);
        $starts = [];
        for (; $day->lessThan($end); $day = $day->addDay()) {
            foreach ($times as $t) {
                if ($day->dayOfWeekIso === (int) $t['weekday']) {
                    [$h, $m] = array_map('intval', explode(':', $t['start']));
                    $starts[] = $day->setTime($h, $m);
                }
            }
        }
        usort($starts, fn ($a, $b) => $a <=> $b);

        return $starts;
    }

    /** @param  list<array{weekday: int, start: string}>  $times */
    public static function check(array $times): void
    {
        if ($times === [] || count($times) > 14) {
            throw ValidationException::withMessages(['times' => __('scheduling::lessons.errors.times')]);
        }
        foreach ($times as $t) {
            if (! is_array($t) || ! in_array((int) ($t['weekday'] ?? 0), range(1, 7), true) || ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($t['start'] ?? ''))) {
                throw ValidationException::withMessages(['times' => __('scheduling::lessons.errors.times')]);
            }
        }
    }
}

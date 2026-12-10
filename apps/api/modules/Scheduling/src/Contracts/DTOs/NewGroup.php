<?php

namespace Modules\Scheduling\Contracts\DTOs;

use Carbon\CarbonImmutable;

/**
 * A group (halaqa) to open: the teacher, subject, lesson length, its weekly
 * times on the teacher's clock, its seats, and from which day (and for how
 * many weeks) its lessons go on the calendar.
 */
final readonly class NewGroup
{
    /** @param  list<array{weekday: int, start: string}>  $times  ISO weekday and "H:i" on the teacher's clock */
    public function __construct(
        public string $teacherId,
        public string $subjectId,
        public int $sessionMinutes,
        public array $times,
        public ?int $capacity = null,
        public ?int $minToStart = null,
        public ?CarbonImmutable $startsOn = null,
        public ?string $name = null,
        public int $weeks = 8,
    ) {}
}

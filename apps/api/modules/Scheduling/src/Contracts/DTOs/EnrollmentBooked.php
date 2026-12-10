<?php

namespace Modules\Scheduling\Contracts\DTOs;

use Carbon\CarbonImmutable;

/** A course booked: its enrollment, how many lessons were put on the calendar and the first one. */
final readonly class EnrollmentBooked
{
    /** @param  list<string>  $skippedDates  local dates the teacher or student was already booked */
    public function __construct(
        public string $enrollmentId,
        public int $sessions,
        public ?CarbonImmutable $firstSession,
        public array $skippedDates = [],
    ) {}
}

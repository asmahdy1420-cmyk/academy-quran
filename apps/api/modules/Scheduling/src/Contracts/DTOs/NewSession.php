<?php

namespace Modules\Scheduling\Contracts\DTOs;

use Carbon\CarbonImmutable;

/** One lesson to put on the calendar: a student's (enrollmentId) or a group's (groupId, its members seated). */
final readonly class NewSession
{
    public function __construct(
        public string $teacherId,
        public ?string $studentId,
        public string $subjectId,
        public CarbonImmutable $startsAt,
        public int $durationMin,
        public string $anchorTimezone = 'UTC',
        public string $type = 'regular',
        public ?string $enrollmentId = null,
        public ?string $groupId = null,
    ) {}
}

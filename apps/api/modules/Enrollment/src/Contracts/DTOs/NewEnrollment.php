<?php

namespace Modules\Enrollment\Contracts\DTOs;

use Carbon\CarbonImmutable;
use Modules\Enrollment\Contracts\EnrollmentStatus;

/** A student starting a subject with a teacher. */
final readonly class NewEnrollment
{
    public function __construct(
        public string $studentId,
        public string $subjectId,
        public string $teacherId,
        public CarbonImmutable $startDate,
        public EnrollmentStatus $status = EnrollmentStatus::Active,
        public ?string $programId = null,
        public ?string $actorId = null,
    ) {}
}

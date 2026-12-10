<?php

namespace Modules\Enrollment\Contracts;

use Carbon\CarbonImmutable;
use Modules\Enrollment\Contracts\DTOs\EnrollmentData;
use Modules\Enrollment\Contracts\DTOs\NewEnrollment;

/** A student's course: a subject with a teacher (lite: the platform's EnrollmentApi, only what this app uses). */
interface EnrollmentApi
{
    public function create(NewEnrollment $new): string;

    public function reassignTeacher(string $enrollmentId, string $teacherId, CarbonImmutable $from, ?string $actorId = null): void;

    /** The program (curriculum) the course follows; its published version at that moment. */
    public function attachCurriculum(string $enrollmentId, ?string $programId, ?string $actorId = null): void;

    /** A course waiting for its first payment (or approval) made active. */
    public function activate(string $enrollmentId, ?string $actorId = null, string $reason = 'activated'): void;

    /** A break in the course, first and last day included: its Quran plan freezes and no exam is booked then. */
    public function pause(string $enrollmentId, CarbonImmutable $from, CarbonImmutable $until, string $reason, CarbonImmutable $today, ?string $actorId = null): EnrollmentData;

    public function resume(string $enrollmentId, bool $early, ?string $actorId = null): EnrollmentData;

    public function end(string $enrollmentId, CarbonImmutable $on, string $reason, CarbonImmutable $today, ?string $actorId = null): EnrollmentData;

    public function find(string $enrollmentId): ?EnrollmentData;

    /** @return list<EnrollmentData> */
    public function forStudent(string $studentId): array;
}

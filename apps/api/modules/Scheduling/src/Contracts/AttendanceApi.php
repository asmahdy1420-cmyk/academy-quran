<?php

namespace Modules\Scheduling\Contracts;

use Carbon\CarbonImmutable;
use Modules\Scheduling\Contracts\DTOs\LearnerLesson;
use Modules\Scheduling\Contracts\DTOs\LessonCard;

/** Lessons and who came (lite: the platform's AttendanceApi, only what this app uses). */
interface AttendanceApi
{
    public function lesson(string $sessionId): ?LessonCard;

    /** @return list<LessonCard> a teacher's lessons starting in [from, to) */
    public function lessonsOf(string $teacherId, CarbonImmutable $from, CarbonImmutable $to): array;

    /** @return list<LearnerLesson> */
    public function lessonsOfStudent(string $studentId, CarbonImmutable $from, CarbonImmutable $to): array;

    /** @return list<string> */
    public function inClassroom(string $sessionId): array;

    public function participantJoined(string $sessionId, string $userId, CarbonImmutable $at, string $source = 'provider'): void;

    public function participantLeft(string $sessionId, string $userId, CarbonImmutable $at, string $source = 'provider'): void;
}

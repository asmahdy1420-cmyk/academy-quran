<?php

namespace Modules\Learning\Contracts;

use Carbon\CarbonImmutable;
use Modules\Learning\Contracts\DTOs\HomeworkLine;
use Modules\Learning\Contracts\DTOs\LessonReport;
use Modules\Learning\Contracts\DTOs\PlanLine;

/** What other modules may ask of Learning. */
interface LearningApi
{
    /**
     * Today's plan for a lesson of this enrollment, with each lesson's materials (signed links; the teachers-only ones
     * only for a teacher); empty when it follows no program.
     *
     * @return list<PlanLine>
     */
    public function planFor(?string $enrollmentId, CarbonImmutable $lessonStart, bool $forTeacher = true): array;

    /** The last homework the student was set before this lesson: in the course when there is one, else any of theirs. */
    public function lastHomework(string $studentId, ?string $enrollmentId, CarbonImmutable $lessonStart): ?HomeworkLine;

    /** A lesson report with its curriculum lessons' outcomes; null when there is none. */
    public function lessonReport(string $reportId): ?LessonReport;

    /** @return list<string> the ids of a lesson's reports (one a student) */
    public function reportIdsOf(string $sessionId): array;

    /** Whether a report of the lesson has been handed in (submitted or reviewed). */
    public function reportHandedIn(string $sessionId): bool;
}

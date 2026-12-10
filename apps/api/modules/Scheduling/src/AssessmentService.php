<?php

namespace Modules\Scheduling;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Enrollment\Contracts\EnrollmentApi;
use Modules\Identity\Models\User;
use Modules\Scheduling\Actions\CancelSession;
use Modules\Scheduling\Actions\ScheduleSession;
use Modules\Scheduling\Contracts\AssessmentLessons;
use Modules\Scheduling\Contracts\DTOs\AssessmentBooking;
use Modules\Scheduling\Contracts\DTOs\NewSession;
use Modules\Scheduling\Domain\Enums\SessionStatus;
use Modules\Scheduling\Domain\Models\Session;

/** Assessment lessons (the Quran's exams): a running course, a teacher to examine, nobody booked twice at once. */
final class AssessmentService implements AssessmentLessons
{
    public function __construct(
        private readonly EnrollmentApi $enrollments,
        private readonly ScheduleSession $schedule,
        private readonly CancelSession $cancel,
    ) {}

    public function book(AssessmentBooking $booking): string
    {
        $course = $this->enrollments->find($booking->enrollmentId);
        if ($course === null || ! $course->status->makesLessons()) {
            throw ValidationException::withMessages(['enrollment_id' => __('scheduling::lessons.errors.course_not_running')]);
        }
        $examiner = User::query()->find($booking->examinerId);
        // Who may examine is the Quran's rule (its settings); here only someone of the academy who can sign in.
        if ($examiner === null || ! $examiner->isActive()) {
            throw ValidationException::withMessages(['examiner_id' => __('scheduling::lessons.errors.teacher')]);
        }
        if ($booking->startsAt->isPast()) {
            throw ValidationException::withMessages(['starts_at' => __('scheduling::lessons.errors.past')]);
        }
        $day = $booking->startsAt->setTimezone((string) (DB::table('users')->where('id', $course->teacherId)->value('timezone') ?: 'UTC'))->toDateString();
        if ($course->endedBy($day)) {
            throw ValidationException::withMessages(['starts_at' => __('scheduling::courses.errors.ended_then')]);
        }
        if ($course->pausedOn($day)) {
            throw ValidationException::withMessages(['starts_at' => __('scheduling::courses.errors.paused_then', [
                'until' => $course->pausedUntil?->locale(app()->getLocale())->translatedFormat('j F'),
            ])]);
        }
        $tz = (string) ($examiner->timezone ?: config('app.timezone'));

        return DB::transaction(fn () => $this->schedule->handle(new NewSession(
            $booking->examinerId, $course->studentId, $course->subjectId, $booking->startsAt, $booking->durationMin, $tz, 'assessment', $course->id,
        ))->id);
    }

    public function cancel(string $sessionId, ?string $actorId): void
    {
        $session = Session::query()->find($sessionId);
        if ($session === null || ! in_array($session->status, [SessionStatus::Scheduled, SessionStatus::NeedsReview], true)) {
            return;
        }
        $this->cancel->handle($session, 'assessment_cancelled', $actorId);
    }
}

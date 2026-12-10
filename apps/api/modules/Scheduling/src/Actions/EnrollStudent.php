<?php

namespace Modules\Scheduling\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Enrollment\Contracts\DTOs\NewEnrollment;
use Modules\Enrollment\Contracts\EnrollmentApi;
use Modules\Scheduling\Contracts\DTOs\EnrollmentBooked;
use Modules\Scheduling\Contracts\DTOs\NewSession;
use Modules\Scheduling\Support\WeeklyTimes;

/**
 * A student's course with a teacher (one to one), and its lessons on the
 * calendar: given times, or weekly times for a number of weeks. A time the
 * teacher or the student is already booked is skipped and named.
 */
final class EnrollStudent
{
    public function __construct(
        private readonly EnrollmentApi $enrollments,
        private readonly ScheduleSession $schedule,
    ) {}

    /** @param  list<CarbonImmutable|int>  $starts  each lesson's start (or a Unix time) */
    public function handle(string $studentId, string $subjectId, string $teacherId, array $starts, int $durationMin, ?string $actorId = null, ?string $programId = null): EnrollmentBooked
    {
        if ($durationMin < 10 || $durationMin > 240) {
            throw ValidationException::withMessages(['duration' => __('scheduling::lessons.errors.duration')]);
        }
        $tz = (string) (DB::table('users')->where('id', $teacherId)->value('timezone') ?: config('app.timezone'));

        return DB::transaction(function () use ($studentId, $subjectId, $teacherId, $starts, $durationMin, $actorId, $programId, $tz) {
            $enrollmentId = $this->enrollments->create(new NewEnrollment($studentId, $subjectId, $teacherId, CarbonImmutable::now()->startOfDay(), programId: $programId, actorId: $actorId));
            $made = 0;
            $first = null;
            $skipped = [];
            foreach ($starts as $start) {
                $at = $start instanceof CarbonImmutable ? $start : CarbonImmutable::createFromTimestamp($start);
                try {
                    DB::transaction(fn () => $this->schedule->handle(new NewSession($teacherId, $studentId, $subjectId, $at, $durationMin, $tz, enrollmentId: $enrollmentId)));
                    $made++;
                    $first = $first === null || $at->lessThan($first) ? $at : $first;
                } catch (ValidationException) {
                    $skipped[] = $at->setTimezone($tz)->toDateString();
                }
            }

            return new EnrollmentBooked($enrollmentId, $made, $first, $skipped);
        });
    }

    /**
     * The same, from weekly times on the teacher's clock for a number of weeks from a day.
     *
     * @param  list<array{weekday: int, start: string}>  $times
     */
    public function weekly(string $studentId, string $subjectId, string $teacherId, array $times, int $weeks, int $durationMin, ?CarbonImmutable $from = null, ?string $actorId = null, ?string $programId = null): EnrollmentBooked
    {
        $tz = (string) (DB::table('users')->where('id', $teacherId)->value('timezone') ?: config('app.timezone'));

        return $this->handle($studentId, $subjectId, $teacherId, WeeklyTimes::starts($times, $tz, $from ?? CarbonImmutable::now(), $weeks), $durationMin, $actorId, $programId);
    }
}

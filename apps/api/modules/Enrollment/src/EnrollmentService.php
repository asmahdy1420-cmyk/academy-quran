<?php

namespace Modules\Enrollment;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Curriculum\Contracts\CurriculumApi;
use Modules\Enrollment\Contracts\DTOs\EnrollmentData;
use Modules\Enrollment\Contracts\DTOs\NewEnrollment;
use Modules\Enrollment\Contracts\EnrollmentApi;
use Modules\Enrollment\Contracts\EnrollmentStatus;
use Modules\Enrollment\Models\Enrollment;

final class EnrollmentService implements EnrollmentApi
{
    public function __construct(private readonly CurriculumApi $curriculum) {}

    public function create(NewEnrollment $new): string
    {
        $enrollment = Enrollment::query()->create([
            'student_id' => $new->studentId, 'subject_id' => $new->subjectId, 'teacher_id' => $new->teacherId,
            'status' => $new->status, 'start_date' => $new->startDate->toDateString(), 'created_by' => $new->actorId,
        ]);
        if ($new->programId !== null) {
            $this->attachCurriculum($enrollment->id, $new->programId, $new->actorId);
        }

        return $enrollment->id;
    }

    public function reassignTeacher(string $enrollmentId, string $teacherId, CarbonImmutable $from, ?string $actorId = null): void
    {
        DB::transaction(function () use ($enrollmentId, $teacherId, $from) {
            Enrollment::query()->whereKey($enrollmentId)->update(['teacher_id' => $teacherId]);
            DB::table('sessions')->where('enrollment_id', $enrollmentId)->where('status', 'scheduled')->where('starts_at', '>=', $from)
                ->update(['teacher_id' => $teacherId, 'updated_at' => now()]);
        });
    }

    public function attachCurriculum(string $enrollmentId, ?string $programId, ?string $actorId = null): void
    {
        $version = $programId === null ? null : $this->curriculum->publishedVersion($programId);
        if ($programId !== null && $version === null) {
            throw ValidationException::withMessages(['program_id' => __('validation.exists', ['attribute' => 'program'])]);
        }
        Enrollment::query()->whereKey($enrollmentId)->update(['program_id' => $programId, 'curriculum_version_id' => $version]);
    }

    public function activate(string $enrollmentId, ?string $actorId = null, string $reason = 'activated'): void
    {
        Enrollment::query()->whereKey($enrollmentId)->where('status', EnrollmentStatus::PendingPayment->value)->update(['status' => EnrollmentStatus::Active->value]);
    }

    /**
     * A break in the course, its first and last day included (a trip, an exam season): the Quran plan freezes then and
     * no exam is booked on those days. A pause that starts today takes effect now.
     */
    public function pause(string $enrollmentId, CarbonImmutable $from, CarbonImmutable $until, string $reason, CarbonImmutable $today, ?string $actorId = null): EnrollmentData
    {
        [$from, $until, $today] = [$from->startOfDay(), $until->startOfDay(), $today->startOfDay()];
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages(['reason' => __('enrollment::enrollment.errors.reason')]);
        }
        if ($until->lessThan($from) || $from->diffInDays($until) + 1 > 120) {
            throw ValidationException::withMessages(['until' => __('enrollment::enrollment.errors.pause_dates')]);
        }

        return DB::transaction(function () use ($enrollmentId, $from, $until, $reason, $today) {
            $enrollment = Enrollment::query()->whereKey($enrollmentId)->lockForUpdate()->firstOrFail();
            if (! in_array($enrollment->status, [EnrollmentStatus::Active, EnrollmentStatus::Paused], true) || $enrollment->ends_on !== null) {
                throw ValidationException::withMessages(['enrollment' => __('enrollment::enrollment.errors.not_pausable')]);
            }
            if ($from->lessThan($today)) {
                throw ValidationException::withMessages(['from' => __('enrollment::enrollment.errors.pause_past')]);
            }
            $enrollment->fill(['paused_from' => $from->toDateString(), 'paused_until' => $until->toDateString(), 'pause_reason' => $reason]
                + ($from->lessThanOrEqualTo($today) ? ['status' => EnrollmentStatus::Paused] : []))->save();

            return $enrollment->refresh()->toData();
        });
    }

    /** The pause over (early, or on its last day): the course runs again from today. */
    public function resume(string $enrollmentId, bool $early, ?string $actorId = null): EnrollmentData
    {
        $enrollment = Enrollment::query()->findOrFail($enrollmentId);
        $enrollment->fill(['paused_from' => null, 'paused_until' => null, 'pause_reason' => null]
            + ($enrollment->status === EnrollmentStatus::Paused ? ['status' => EnrollmentStatus::Active] : []))->save();

        return $enrollment->toData();
    }

    public function end(string $enrollmentId, CarbonImmutable $on, string $reason, CarbonImmutable $today, ?string $actorId = null): EnrollmentData
    {
        $enrollment = Enrollment::query()->findOrFail($enrollmentId);
        $now = $on->lessThanOrEqualTo($today);
        $enrollment->fill(['ends_on' => $on->toDateString(), 'end_reason' => $reason] + ($now ? ['status' => EnrollmentStatus::Ended, 'ended_at' => now()] : []))->save();

        return $enrollment->toData();
    }

    public function find(string $enrollmentId): ?EnrollmentData
    {
        if (! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $enrollmentId)) {
            return null;
        }

        return Enrollment::query()->find($enrollmentId)?->toData();
    }

    public function forStudent(string $studentId): array
    {
        return Enrollment::query()->where('student_id', $studentId)->orderBy('start_date')->get()->map(fn (Enrollment $e) => $e->toData())->all();
    }
}

<?php

namespace Modules\Scheduling\Actions\Groups;

use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Enrollment\Contracts\DTOs\NewEnrollment;
use Modules\Enrollment\Contracts\EnrollmentApi;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\Scheduling\Actions\ScheduleSession;
use Modules\Scheduling\Contracts\DTOs\GroupJoined;
use Modules\Scheduling\Domain\Models\LessonGroup;
use Modules\Scheduling\Domain\Models\Session;

/**
 * A student takes a seat in a group: a course of their own (an enrollment
 * with the group's teacher and subject) and a seat in each of the group's
 * lessons still to come. A lesson they are booked elsewhere at the same
 * time is left without them.
 */
final class JoinGroup
{
    public function __construct(private readonly EnrollmentApi $enrollments) {}

    public function handle(string $groupId, string $studentId, ?string $actorId = null): GroupJoined
    {
        return DB::transaction(function () use ($groupId, $studentId, $actorId) {
            $group = LessonGroup::query()->lockForUpdate()->find($groupId);
            if ($group === null || $group->status !== 'running') {
                throw ValidationException::withMessages(['group_id' => __('scheduling::lessons.errors.group_closed')]);
            }
            $student = User::query()->find($studentId);
            if ($student === null || ! $student->hasRole(Role::Student)) {
                throw ValidationException::withMessages(['student_id' => __('scheduling::lessons.errors.student')]);
            }
            $live = DB::table('group_members')->where('group_id', $groupId)->whereNull('left_on');
            if ((clone $live)->where('student_id', $studentId)->exists()) {
                throw ValidationException::withMessages(['student_id' => __('scheduling::lessons.errors.already_in')]);
            }
            $seat = (clone $live)->count() + 1;
            if ($seat > $group->capacity) {
                throw ValidationException::withMessages(['group_id' => __('scheduling::lessons.errors.full')]);
            }
            $today = CarbonImmutable::now()->setTimezone($group->anchor_tz)->toDateString();
            $enrollmentId = $this->enrollments->create(new NewEnrollment($studentId, $group->subject_id, $group->teacher_id, CarbonImmutable::parse($today), actorId: $actorId));
            $memberId = (string) Str::uuid7();
            DB::table('group_members')->insert([
                'id' => $memberId,
                'academy_id' => $group->academy_id,
                'group_id' => $groupId,
                'enrollment_id' => $enrollmentId,
                'student_id' => $studentId,
                'joined_on' => $today,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $lessons = 0;
            $coming = Session::query()->where('group_id', $groupId)->where('starts_at', '>', CarbonImmutable::now())
                ->whereIn('status', ['scheduled'])->orderBy('starts_at')->get();
            foreach ($coming as $session) {
                try {
                    DB::transaction(fn () => ScheduleSession::seat($session, $studentId, 'student', $enrollmentId));
                    $lessons++;
                } catch (QueryException $e) {
                    if (! str_contains($e->getMessage(), 'no_double_booking')) {
                        throw $e;
                    }
                }
            }

            return new GroupJoined($enrollmentId, $memberId, $seat, (int) $group->capacity, $lessons);
        });
    }
}

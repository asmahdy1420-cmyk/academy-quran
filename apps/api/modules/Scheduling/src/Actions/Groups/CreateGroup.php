<?php

namespace Modules\Scheduling\Actions\Groups;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\Scheduling\Actions\ScheduleSession;
use Modules\Scheduling\Contracts\DTOs\NewGroup;
use Modules\Scheduling\Contracts\DTOs\NewSession;
use Modules\Scheduling\Domain\Models\LessonGroup;
use Modules\Scheduling\Support\WeeklyTimes;

/**
 * Opens a group (halaqa) with a teacher: its weekly times on the teacher's
 * clock and its lessons on the calendar for the weeks asked. Students join
 * it after (JoinGroup) and take their seats in the lessons still to come.
 */
final class CreateGroup
{
    public const DEFAULT_CAPACITY = 8;

    public function __construct(private readonly ScheduleSession $schedule) {}

    public function handle(NewGroup $new, ?string $actorId = null): LessonGroup
    {
        $teacher = User::query()->find($new->teacherId);
        if ($teacher === null || ! $teacher->hasRole(Role::Teacher)) {
            throw ValidationException::withMessages(['teacher_id' => __('scheduling::lessons.errors.teacher')]);
        }
        $capacity = $new->capacity ?? self::DEFAULT_CAPACITY;
        if ($capacity < 2 || $capacity > 40 || ($new->minToStart !== null && ($new->minToStart < 1 || $new->minToStart > $capacity))) {
            throw ValidationException::withMessages(['capacity' => __('scheduling::lessons.errors.capacity')]);
        }
        if ($new->sessionMinutes < 10 || $new->sessionMinutes > 240) {
            throw ValidationException::withMessages(['duration' => __('scheduling::lessons.errors.duration')]);
        }
        WeeklyTimes::check($new->times);
        $tz = (string) ($teacher->timezone ?: config('app.timezone'));
        $from = $new->startsOn ?? CarbonImmutable::now();

        return DB::transaction(function () use ($new, $actorId, $capacity, $tz, $from) {
            $group = LessonGroup::query()->create([
                'teacher_id' => $new->teacherId,
                'subject_id' => $new->subjectId,
                'capacity' => $capacity,
                'min_to_start' => $new->minToStart,
                'session_minutes' => $new->sessionMinutes,
                'sessions_per_week' => count($new->times),
                'times' => array_values($new->times),
                'anchor_tz' => $tz,
                'status' => 'running',
                'started_on' => $from->setTimezone($tz)->toDateString(),
                'name' => $new->name,
                'created_by' => $actorId,
            ]);
            foreach (WeeklyTimes::starts($new->times, $tz, $from, $new->weeks) as $start) {
                $this->schedule->handle(new NewSession($new->teacherId, null, $new->subjectId, $start, $new->sessionMinutes, $tz, groupId: $group->id));
            }

            return $group;
        });
    }
}

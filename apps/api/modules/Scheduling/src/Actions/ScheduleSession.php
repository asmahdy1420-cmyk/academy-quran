<?php

namespace Modules\Scheduling\Actions;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Scheduling\Contracts\DTOs\NewSession;
use Modules\Scheduling\Domain\Models\Session;

/**
 * Puts one lesson on the calendar with its teacher and students seated.
 * Nobody is booked twice at once: the database refuses an overlap
 * (session_participants_no_double_booking), and this says so in words.
 */
final class ScheduleSession
{
    /** @param  list<array{id: string, enrollment_id: ?string}>  $students  seated students (a group's members) */
    public function handle(NewSession $new, array $students = []): Session
    {
        if ($new->studentId !== null && $students === []) {
            $students = [['id' => $new->studentId, 'enrollment_id' => $new->enrollmentId]];
        }
        $endsAt = $new->startsAt->addMinutes($new->durationMin);

        try {
            return DB::transaction(function () use ($new, $students, $endsAt) {
                $session = Session::query()->create([
                    'type' => $new->type,
                    'teacher_id' => $new->teacherId,
                    'subject_id' => $new->subjectId,
                    'enrollment_id' => $new->groupId === null ? $new->enrollmentId : null,
                    'group_id' => $new->groupId,
                    'starts_at' => $new->startsAt->utc(),
                    'ends_at' => $endsAt->utc(),
                    'anchor_tz' => $new->anchorTimezone,
                ]);
                self::seat($session, $new->teacherId, 'teacher', null);
                foreach ($students as $student) {
                    self::seat($session, $student['id'], 'student', $student['enrollment_id'] ?? null);
                }

                return $session;
            });
        } catch (QueryException $e) {
            if (str_contains($e->getMessage(), 'no_double_booking')) {
                throw ValidationException::withMessages(['starts_at' => __('scheduling::lessons.errors.clash')]);
            }
            throw $e;
        }
    }

    /** Seats someone in a lesson for its whole length. */
    public static function seat(Session $session, string $userId, string $role, ?string $enrollmentId): void
    {
        DB::table('session_participants')->insert([
            'academy_id' => $session->academy_id,
            'session_id' => $session->id,
            'user_id' => $userId,
            'role' => $role,
            'enrollment_id' => $enrollmentId,
            'block_period' => DB::raw("tstzrange('".$session->starts_at->toIso8601String()."', '".$session->ends_at->toIso8601String()."', '[)')"),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

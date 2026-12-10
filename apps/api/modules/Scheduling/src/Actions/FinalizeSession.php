<?php

namespace Modules\Scheduling\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Scheduling\Contracts\Events\SessionFinalized;
use Modules\Scheduling\Domain\Enums\SessionStatus;
use Modules\Scheduling\Domain\Models\Session;

/**
 * Closes a lesson with what happened: completed, the student absent or the
 * teacher absent. The teacher (or the academy) says it after the lesson; the
 * sweeper (ApplyAttendanceDeadlines) says it from the joins it saw. A group
 * lesson keeps each seat's own outcome (attended or absent). It fires
 * SessionFinalized once, after commit; Learning opens the reports from it.
 */
final class FinalizeSession
{
    public const OUTCOMES = ['completed', 'student_absent', 'teacher_absent'];

    /** @param  array<string, string>  $seats  a group lesson's outcome per student: attended | absent (missing: attended) */
    public function handle(Session|string $session, string $outcome, ?string $actorId = null, array $seats = []): Session
    {
        if (! in_array($outcome, self::OUTCOMES, true)) {
            throw ValidationException::withMessages(['outcome' => __('scheduling::lessons.errors.outcome')]);
        }

        return DB::transaction(function () use ($session, $outcome, $actorId, $seats) {
            $session = Session::query()->lockForUpdate()->findOrFail($session instanceof Session ? $session->id : $session);
            if (! in_array($session->status, [SessionStatus::Scheduled, SessionStatus::InProgress, SessionStatus::NeedsReview], true)) {
                throw ValidationException::withMessages(['session' => __('scheduling::lessons.errors.closed')]);
            }
            if ($session->starts_at->isFuture()) {
                throw ValidationException::withMessages(['session' => __('scheduling::lessons.errors.not_started')]);
            }
            foreach (DB::table('session_participants')->where('session_id', $session->id)->where('role', 'student')->where('is_active', true)->pluck('user_id') as $studentId) {
                $seat = match ($outcome) {
                    'completed' => ($seats[$studentId] ?? 'attended') === 'absent' ? 'absent' : 'attended',
                    'student_absent' => 'absent',
                    default => 'excused',
                };
                DB::table('session_participants')->where('session_id', $session->id)->where('user_id', $studentId)->update(['outcome' => $seat, 'updated_at' => now()]);
            }
            $decision = ['by' => $actorId === null ? 'sweeper' : 'person', 'actor_id' => $actorId];
            $session->forceFill(['status' => $outcome, 'decision' => $decision, 'version' => $session->version + 1])->save();
            DB::afterCommit(fn () => event(new SessionFinalized($session->academy_id, $session->id, $outcome, $decision)));

            return $session;
        });
    }
}

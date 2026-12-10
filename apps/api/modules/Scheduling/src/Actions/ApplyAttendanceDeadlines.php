<?php

namespace Modules\Scheduling\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Scheduling\Domain\Enums\SessionStatus;
use Modules\Scheduling\Domain\Models\Session;

/**
 * The sweeper for the current academy (lite): ten minutes after a lesson
 * ends, a lesson nobody closed is decided from the joins the class page
 * recorded (RecordParticipantJoin): teacher and a student in, completed
 * (each seat by whether they came); the teacher in and no student, the
 * student absent; the teacher never in, needs review, for the teacher or
 * the academy to say what happened.
 */
final class ApplyAttendanceDeadlines
{
    public const AFTER_END_MIN = 10;

    public function __construct(private readonly FinalizeSession $finalize) {}

    /** @return int how many lessons changed */
    public function handle(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $changed = 0;
        $open = Session::query()->whereIn('status', [SessionStatus::Scheduled->value, SessionStatus::InProgress->value])
            ->where('ends_at', '<=', $now->subMinutes(self::AFTER_END_MIN))->orderBy('ends_at')->limit(500)->get();

        foreach ($open as $session) {
            $seats = DB::table('session_participants')->where('session_id', $session->id)->where('is_active', true)->get(['user_id', 'role', 'first_join_at']);
            $teacherIn = $seats->where('role', 'teacher')->whereNotNull('first_join_at')->isNotEmpty();
            $students = $seats->where('role', 'student');
            $came = $students->whereNotNull('first_join_at');

            if (! $teacherIn) {
                $session->forceFill(['status' => SessionStatus::NeedsReview, 'decision' => ['by' => 'sweeper', 'reason' => 'teacher_not_seen']])->save();
            } elseif ($came->isEmpty()) {
                $this->finalize->handle($session, 'student_absent');
            } else {
                $this->finalize->handle($session, 'completed', null, $students->mapWithKeys(fn ($s) => [$s->user_id => $s->first_join_at === null ? 'absent' : 'attended'])->all());
            }
            $changed++;
        }

        return $changed;
    }
}

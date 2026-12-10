<?php

namespace Modules\Scheduling;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Scheduling\Contracts\AttendanceApi;
use Modules\Scheduling\Contracts\DTOs\LearnerLesson;
use Modules\Scheduling\Contracts\DTOs\LessonCard;

final class AttendanceService implements AttendanceApi
{
    public function lesson(string $sessionId): ?LessonCard
    {
        if (! Str::isUuid($sessionId)) {
            return null;
        }

        return $this->cards(fn ($q) => $q->where('s.id', $sessionId))[0] ?? null;
    }

    public function lessonsOf(string $teacherId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->cards(fn ($q) => $q->where('s.teacher_id', $teacherId)->where('s.starts_at', '>=', $from)->where('s.starts_at', '<', $to));
    }

    public function lessonsOfStudent(string $studentId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return DB::table('sessions as s')
            ->join('session_participants as p', fn ($j) => $j->on('p.academy_id', '=', 's.academy_id')->on('p.session_id', '=', 's.id')
                ->where('p.role', 'student')->where('p.user_id', $studentId))
            ->where('s.starts_at', '>=', $from)->where('s.starts_at', '<', $to)
            ->orderBy('s.starts_at')
            ->get(['s.id', 's.status', 's.starts_at', 's.ends_at', 'p.first_join_at', 'p.last_left_at', 'p.attended_min', DB::raw('coalesce(s.enrollment_id, p.enrollment_id) as enrollment_id')])
            ->map(fn (object $r) => new LearnerLesson(
                $r->id, $r->status, CarbonImmutable::parse($r->starts_at),
                $r->first_join_at === null ? null : CarbonImmutable::parse($r->first_join_at), $r->enrollment_id,
                CarbonImmutable::parse($r->ends_at), $r->last_left_at === null ? null : CarbonImmutable::parse($r->last_left_at), (int) $r->attended_min,
            ))->all();
    }

    public function inClassroom(string $sessionId): array
    {
        return DB::table('session_participants')->where('session_id', $sessionId)->whereNotNull('first_join_at')
            ->where(fn ($q) => $q->whereNull('last_left_at')->orWhereColumn('last_left_at', '<', 'first_join_at'))->pluck('user_id')->all();
    }

    public function participantJoined(string $sessionId, string $userId, CarbonImmutable $at, string $source = 'provider'): void
    {
        DB::table('session_participants')->where('session_id', $sessionId)->where('user_id', $userId)->whereNull('first_join_at')
            ->update(['first_join_at' => $at, 'updated_at' => now()]);
        DB::table('sessions')->where('id', $sessionId)->where('status', 'scheduled')->update(['status' => 'in_progress', 'updated_at' => now()]);
    }

    public function participantLeft(string $sessionId, string $userId, CarbonImmutable $at, string $source = 'provider'): void
    {
        DB::table('session_participants')->where('session_id', $sessionId)->where('user_id', $userId)->update(['last_left_at' => $at, 'updated_at' => now()]);
    }

    /** @return list<LessonCard> */
    private function cards(callable $where): array
    {
        $query = DB::table('sessions as s')
            ->join('users as t', fn ($j) => $j->on('t.academy_id', '=', 's.academy_id')->on('t.id', '=', 's.teacher_id'))
            ->join('subjects as su', fn ($j) => $j->on('su.academy_id', '=', 's.academy_id')->on('su.id', '=', 's.subject_id'))
            ->leftJoin('lesson_groups as g', fn ($j) => $j->on('g.academy_id', '=', 's.academy_id')->on('g.id', '=', 's.group_id'))
            ->orderBy('s.starts_at')
            ->select('s.id', 's.status', 's.starts_at', 's.ends_at', 's.teacher_id', 't.name as teacher', 'su.name_ar', 'su.name_en', 's.enrollment_id', 's.group_id', 'g.capacity');
        $where($query);
        $rows = $query->get();
        $students = $rows->isEmpty() ? collect() : DB::table('session_participants as p')
            ->join('users as st', fn ($j) => $j->on('st.academy_id', '=', 'p.academy_id')->on('st.id', '=', 'p.user_id'))
            ->whereIn('p.session_id', $rows->pluck('id')->all())->where('p.role', 'student')->where('p.is_active', true)
            ->orderBy('st.name')->orderBy('p.user_id')
            ->get(['p.session_id', 'p.user_id', 'st.name'])->groupBy('session_id');

        return $rows->map(function (object $r) use ($students) {
            $seated = ($students[$r->id] ?? collect())->map(fn (object $p) => ['id' => $p->user_id, 'name' => (string) $p->name, 'first_name' => self::firstName((string) $p->name)])->values()->all();

            return new LessonCard(
                $r->id, $r->status, CarbonImmutable::parse($r->starts_at), CarbonImmutable::parse($r->ends_at),
                $r->teacher_id, $r->teacher, $seated[0]['id'] ?? null, (string) ($seated[0]['name'] ?? ''), $r->name_ar, $r->name_en, $r->enrollment_id,
                $seated, $r->group_id, $r->capacity === null ? null : (int) $r->capacity,
            );
        })->all();
    }

    public static function firstName(string $name): string
    {
        return (string) (preg_split('/\s+/u', trim($name))[0] ?? '');
    }
}

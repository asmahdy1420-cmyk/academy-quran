<?php

namespace App\Http\Api;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Modules\SharedKernel\Time\LocalTimePresenter;

/**
 * Lessons for the apps: a teacher's, or one learner's (their own course and the halaqat they sit in), shaped as the
 * apps' Lesson (id, starts_at, ends_at, minutes, subject, with, status, type, join). Rattil keeps no cancelling,
 * disputes or substitutes from the apps: the academy's office does those.
 */
final class LessonRows
{
    /** The class page opens this many minutes before a lesson and stays open until it ends. */
    public const OPENS_BEFORE = 10;

    public function __construct(private readonly LocalTimePresenter $time) {}

    /** @return list<object> */
    public function forTeacher(string $teacherId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->query()->where('s.teacher_id', $teacherId)
            ->where('s.starts_at', '>=', $from)->where('s.starts_at', '<', $to)->orderBy('s.starts_at')->get()->all();
    }

    /** @return list<object> upcoming (from the start of today) or past ones, nearest first */
    public function forLearner(string $learnerId, bool $past, int $limit = 60): array
    {
        $now = CarbonImmutable::now();

        return $this->query()
            ->whereExists(fn ($q) => $q->from('session_participants as p')->whereColumn('p.session_id', 's.id')
                ->where('p.user_id', $learnerId)->where('p.role', 'student')->where('p.is_active', true))
            ->when($past, fn ($q) => $q->where('s.ends_at', '<', $now)->orderByDesc('s.starts_at'),
                fn ($q) => $q->where('s.ends_at', '>=', $now)->orderBy('s.starts_at'))
            ->limit($limit)->get()->all();
    }

    /** @return array<string, mixed> one lesson as the apps read it; $viewer is who opens the class page */
    public function present(object $row, string $viewer, bool $forTeacher): array
    {
        $now = CarbonImmutable::now();
        $starts = CarbonImmutable::parse($row->starts_at);
        $ends = CarbonImmutable::parse($row->ends_at);
        $opensAt = $starts->subMinutes(self::OPENS_BEFORE);
        $live = in_array($row->status, ['scheduled', 'in_progress'], true);
        $open = $live && $now->greaterThanOrEqualTo($opensAt) && $now->lessThan($ends);
        $name = app()->getLocale() === 'ar' ? $row->subject_ar : ($row->subject_en ?: $row->subject_ar);

        return [
            'id' => $row->id,
            'starts_at' => $this->time->present($starts),
            'ends_at' => $this->time->present($ends),
            'minutes' => (int) $starts->diffInMinutes($ends),
            'subject' => $name,
            'with' => $forTeacher ? (string) ($row->student_names ?? '') : (string) $row->teacher_name,
            'status' => $row->status,
            'status_label' => __('academy.lessons.statuses.'.$row->status),
            'type' => $row->type,
            'type_label' => __('academy.lessons.types.'.$row->type),
            'format' => $row->group_id === null ? 'private' : 'group',
            'group' => $row->group_id === null ? null : ['id' => $row->group_id, 'name' => $name],
            'cancelled_because' => $row->status === 'cancelled' ? $row->cancel_reason : null,
            'join' => [
                'open' => $open,
                'opens_at' => $live ? $this->time->present($opensAt) : null,
                /** The class page, signed for this person; null until it opens. */
                'url' => $open ? url(URL::temporarySignedRoute('classroom.page', $ends->addMinutes(30), ['session' => $row->id, 'u' => $viewer], absolute: false)) : null,
            ],
            'can_cancel' => false,
            'can_dispute' => false,
        ];
    }

    public static function isUuid(?string $id): bool
    {
        return $id !== null && Str::isUuid($id);
    }

    private function query()
    {
        $students = DB::table('session_participants as sp')->join('users as su', 'su.id', '=', 'sp.user_id')
            ->whereColumn('sp.session_id', 's.id')->where('sp.role', 'student')->where('sp.is_active', true)
            ->selectRaw("string_agg(su.name, '، ' order by su.name)");

        return DB::table('sessions as s')
            ->join('users as t', 't.id', '=', 's.teacher_id')
            ->join('subjects as sub', 'sub.id', '=', 's.subject_id')
            ->select('s.id', 's.starts_at', 's.ends_at', 's.status', 's.type', 's.group_id', 's.cancel_reason',
                't.name as teacher_name', 'sub.name_ar as subject_ar', 'sub.name_en as subject_en')
            ->selectSub($students, 'student_names');
    }
}

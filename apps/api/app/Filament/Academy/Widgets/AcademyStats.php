<?php

namespace App\Filament\Academy\Widgets;

use App\Filament\Academy\Pages\Groups;
use App\Filament\Academy\Pages\Lessons;
use App\Filament\Academy\Pages\Students;
use App\Filament\Academy\Pages\Teachers;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Modules\SharedKernel\Time\Clock;
use Modules\SharedKernel\Time\ViewerTimezone;

/** The academy at a glance: its people, this week's lessons and attendance, the reports and homework waiting, today's lessons and the last reports. */
final class AcademyStats extends Widget
{
    protected string $view = 'academy.stats';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /** Drawn with the page: no placeholder that jumps, no extra request. */
    protected static bool $isLazy = false;

    /** @return array<string, mixed> */
    public function data(): array
    {
        $now = CarbonImmutable::now();
        $tz = app(ViewerTimezone::class)->effective();
        $local = $now->setTimezone($tz);
        $today = [$local->startOfDay()->utc(), $local->endOfDay()->utc()];
        $week = [$local->startOfWeek(CarbonImmutable::SATURDAY)->utc(), $local->startOfWeek(CarbonImmutable::SATURDAY)->addWeek()->utc()];
        $seats = DB::table('session_participants as p')->join('sessions as s', 's.id', '=', 'p.session_id')
            ->where('p.role', 'student')->where('p.is_active', true)->where('s.status', 'completed')->where('s.starts_at', '>=', $now->subDays(30));
        $seated = (clone $seats)->count();
        $came = (clone $seats)->whereNotNull('p.first_join_at')->count();
        $lessons = fn (array $between) => DB::table('sessions')->where('status', '!=', 'cancelled')->whereBetween('starts_at', $between);
        // Each lesson's students, by name.
        $names = DB::table('session_participants as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereColumn('p.session_id', 's.id')->where('p.role', 'student')->where('p.is_active', true)
            ->selectRaw("string_agg(u.name, '، ' order by u.name)");
        $when = fn ($at) => CarbonImmutable::parse($at)->setTimezone($tz)->locale(app()->getLocale());

        return [
            'tiles' => [
                ['k' => 'students', 'n' => DB::table('enrollments')->where('status', '!=', 'ended')->distinct()->count('student_id'), 'icon' => 'heroicon-o-academic-cap', 'tone' => 'primary', 'url' => Students::getUrl()],
                ['k' => 'teachers', 'n' => DB::table('user_roles')->where('role', 'teacher')->count(), 'icon' => 'heroicon-o-user-group', 'tone' => 'primary', 'url' => Teachers::getUrl()],
                ['k' => 'groups', 'n' => DB::table('lesson_groups')->where('status', '!=', 'ended')->count(), 'icon' => 'heroicon-o-users', 'tone' => 'info', 'url' => Groups::getUrl()],
                ['k' => 'today', 'n' => $lessons($today)->count(), 'icon' => 'heroicon-o-calendar', 'tone' => 'info', 'url' => Lessons::getUrl()],
                ['k' => 'week', 'n' => $lessons($week)->count(), 'icon' => 'heroicon-o-calendar-days', 'tone' => 'info', 'url' => Lessons::getUrl()],
                ['k' => 'attendance', 'n' => $seated > 0 ? (int) round(100 * $came / $seated) : 0, 'suffix' => '%', 'icon' => 'heroicon-o-check-circle', 'tone' => 'success', 'url' => null],
                ['k' => 'reports', 'n' => DB::table('session_reports')->whereIn('status', ['due', 'overdue'])->count(), 'icon' => 'heroicon-o-document-text', 'tone' => 'warning', 'url' => null],
                ['k' => 'homework', 'n' => DB::table('homework')->where('status', 'submitted')->count(), 'icon' => 'heroicon-o-pencil-square', 'tone' => 'warning', 'url' => null],
            ],
            'lessons' => DB::table('sessions as s')->join('users as t', 't.id', '=', 's.teacher_id')->where('s.status', '!=', 'cancelled')
                ->where('s.starts_at', '>=', $local->startOfDay()->utc())->orderBy('s.starts_at')->limit(6)
                ->select(['s.id', 's.starts_at', 's.status', 't.name as teacher'])->selectSub($names, 'students')->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'day' => $when($s->starts_at)->isSameDay($local) ? __('academy.overview.today_label') : $when($s->starts_at)->translatedFormat('l j F'),
                    'time' => $when($s->starts_at)->translatedFormat(Clock::pattern('H:i')),
                    'teacher' => $s->teacher,
                    'students' => $s->students,
                    'status' => __('academy.lessons.statuses.'.$s->status),
                    'done' => $s->status === 'completed',
                ])->all(),
            'reports' => DB::table('session_reports as r')->join('users as st', 'st.id', '=', 'r.student_id')->join('users as t', 't.id', '=', 'r.teacher_id')
                ->whereIn('r.status', ['submitted', 'reviewed'])->orderByDesc('r.submitted_at')->limit(5)
                ->get(['r.id', 'r.overall', 'r.notes_for_student', 'r.session_starts_at', 'st.name as student', 't.name as teacher'])
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'student' => $r->student,
                    'teacher' => $r->teacher,
                    'day' => $when($r->session_starts_at)->translatedFormat('l j F'),
                    'overall' => (int) $r->overall,
                    'note' => $r->notes_for_student,
                ])->all(),
        ];
    }
}

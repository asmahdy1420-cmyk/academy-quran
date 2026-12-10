<?php

namespace App\Filament\Teacher\Widgets;

use App\Filament\Teacher\Pages\MyLessons;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Modules\Learning\Filament\Teacher\HomeworkToMark;
use Modules\Learning\Filament\Teacher\MyReports;
use Modules\Learning\Filament\Teacher\MyStudents;
use Modules\Learning\Filament\Teacher\StudentProgress;
use Modules\Learning\Models\Homework;
use Modules\Learning\Models\SessionReport;
use Modules\Learning\Queries\TeacherStudents;
use Modules\SharedKernel\Time\Clock;
use Modules\SharedKernel\Time\ViewerTimezone;

/** The teacher's day: the numbers to act on, the next lessons with the way in, and each student's progress. */
final class TeacherToday extends Widget
{
    protected string $view = 'teacher.today';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    /** Drawn with the page: no placeholder that jumps, no extra request. */
    protected static bool $isLazy = false;

    /** @return array<string, mixed> */
    public function data(): array
    {
        $me = (string) auth()->id();
        $now = CarbonImmutable::now();
        $tz = app(ViewerTimezone::class)->effective();
        $local = $now->setTimezone($tz);
        $at = fn ($t) => CarbonImmutable::parse($t)->setTimezone($tz)->locale(app()->getLocale());
        $names = DB::table('session_participants as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->whereColumn('p.session_id', 's.id')->where('p.role', 'student')->where('p.is_active', true)
            ->selectRaw("string_agg(u.name, '، ' order by u.name)");
        $students = app(TeacherStudents::class)->of($me);

        return [
            'tiles' => [
                ['k' => 'today', 'n' => DB::table('sessions')->where('teacher_id', $me)->where('status', '!=', 'cancelled')
                    ->whereBetween('starts_at', [$local->startOfDay()->utc(), $local->endOfDay()->utc()])->count(), 'icon' => 'heroicon-o-calendar', 'tone' => 'info', 'url' => MyLessons::getUrl()],
                ['k' => 'reports', 'n' => SessionReport::query()->where('teacher_id', $me)->whereIn('status', SessionReport::OPEN)->count(), 'icon' => 'heroicon-o-document-text', 'tone' => 'warning', 'url' => MyReports::getUrl()],
                ['k' => 'homework', 'n' => Homework::query()->where('teacher_id', $me)->where('status', 'submitted')->count(), 'icon' => 'heroicon-o-pencil-square', 'tone' => 'warning', 'url' => HomeworkToMark::getUrl()],
                ['k' => 'students', 'n' => count(array_unique(array_column($students, 'student'))), 'icon' => 'heroicon-o-academic-cap', 'tone' => 'primary', 'url' => MyStudents::getUrl()],
            ],
            'lessons' => DB::table('sessions as s')->where('s.teacher_id', $me)->where('s.status', '!=', 'cancelled')
                ->where('s.starts_at', '>=', $local->startOfDay()->utc())->orderBy('s.starts_at')->limit(5)
                ->select(['s.id', 's.starts_at', 's.status'])->selectSub($names, 'students')->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'day' => $at($s->starts_at)->isSameDay($local) ? __('academy.overview.today_label') : $at($s->starts_at)->translatedFormat('l j F'),
                    'time' => $at($s->starts_at)->translatedFormat(Clock::pattern('H:i')),
                    'students' => $s->students,
                    'status' => __('academy.lessons.statuses.'.$s->status),
                    'done' => $s->status === 'completed',
                    'url' => route('classroom.page', ['session' => $s->id]),
                ])->all(),
            'students' => array_map(fn (array $r) => [
                'id' => $r['enrollment_id'],
                'student' => $r['student'],
                'percent' => $r['percent'],
                'here' => $r['here'],
                'to_mark' => $r['to_mark'],
                'url' => StudentProgress::getUrl(['enrollment' => $r['enrollment_id']]),
            ], array_slice($students, 0, 6)),
        ];
    }
}

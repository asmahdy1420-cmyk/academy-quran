<?php

namespace Modules\Quran\Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Learning\Models\ReportItem;
use Modules\Learning\Models\SessionReport;
use Modules\Quran\Contracts\QuranApi;
use Modules\Quran\Hifz\HifzPages;
use Modules\Quran\Models\RecitationMistake;

/**
 * The demo's mistakes notebook: a few words marked in the last Quran lesson
 * each learner on a Quran course was given a report for, as their teacher
 * would have in the lesson's mushaf, on that lesson's own passage by the
 * platform's word numbers; a learner with no such lesson (a halaqa's) on the
 * first page of their map, in their last lesson held. Only once the server has the Quran's text, and
 * only for a learner with no marks yet.
 */
final class DemoMistakesSeeder extends Seeder
{
    /** Where the marks go in the passage's first two verses: verse (0 or 1), word from 1 (or from the end, negative), kind. */
    private const MARKS = [[0, 2, 'wrong'], [0, -1, 'hesitation'], [1, 1, 'tajweed'], [1, 3, 'wrong']];

    public function run(QuranApi $curriculum, HifzPages $pages): void
    {
        if ($pages->count() === 0) {
            return;
        }
        $done = [];
        $reports = SessionReport::query()->where('kind', 'lesson')->whereIn('status', ['submitted', 'reviewed'])->orderByDesc('session_starts_at')->get();
        foreach ($reports as $report) {
            $student = (string) $report->student_id;
            if (isset($done[$student])) {
                continue;
            }
            if (RecitationMistake::query()->where('student_id', $student)->exists()) {
                $done[$student] = true;

                continue;
            }
            $sources = $curriculum->textSources(ReportItem::query()->where('report_id', $report->id)->pluck('node_id')->all());
            $passage = collect($sources)->first();
            $verses = $passage === null ? [] : ($curriculum->passage($passage)?->verses ?? []);
            if ($verses === []) {
                continue;
            }
            $this->mark($verses, (string) $report->session_id, $student, $report->enrollment_id, (string) $report->teacher_id, CarbonImmutable::parse($report->session_starts_at)->addMinutes(15));
            $done[$student] = true;
        }

        // Learners with no lesson reported on a passage (a halaqa's): their last lesson held, on the first page of their map.
        // A halaqa's learners share their lessons: each on a page of their own, so the marks are theirs.
        $rest = DB::table('hifz_pages')->whereNotIn('student_id', array_keys($done))->select('student_id')
            ->selectRaw('min(page) as page, max(page) as last')->groupBy('student_id')->orderBy('student_id')->get();
        foreach ($rest->values() as $i => $row) {
            $student = (string) $row->student_id;
            if (RecitationMistake::query()->where('student_id', $student)->exists()) {
                continue;
            }
            $lesson = DB::table('sessions as s')->join('session_participants as p', 'p.session_id', '=', 's.id')
                ->where('p.user_id', $student)->where('p.role', 'student')->where('s.status', 'completed')->where('s.type', 'regular')
                ->orderByDesc('s.starts_at')->first(['s.id', 's.starts_at', 's.teacher_id', 'p.enrollment_id']);
            $verses = $curriculum->quranPage(min((int) $row->page + $i, (int) $row->last))?->verses ?? [];
            if ($lesson !== null && $verses !== []) {
                $this->mark($verses, (string) $lesson->id, $student, $lesson->enrollment_id, (string) $lesson->teacher_id, CarbonImmutable::parse($lesson->starts_at)->addMinutes(15));
            }
        }
    }

    /** @param  list<array{surah: int, verse: int, first: int, last: int}>  $verses */
    private function mark(array $verses, string $sessionId, string $student, ?string $enrollmentId, string $teacherId, CarbonImmutable $at): void
    {
        foreach (self::MARKS as [$index, $word, $kind]) {
            $verse = $verses[$index] ?? null;
            if ($verse === null) {
                continue;
            }
            $count = $verse['last'] - $verse['first'] + 1;
            $place = $word < 0 ? $count + $word + 1 : $word;
            if ($place < 1 || $place > $count) {
                continue;
            }
            RecitationMistake::query()->firstOrNew(['session_id' => $sessionId, 'surah' => $verse['surah'], 'verse' => $verse['verse'], 'word' => $place])
                ->forceFill([
                    'student_id' => $student, 'enrollment_id' => $enrollmentId, 'teacher_id' => $teacherId, 'kind' => $kind,
                    'created_at' => $at, 'updated_at' => $at,
                ])->save();
        }
    }
}

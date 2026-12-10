<?php

namespace Modules\Learning\Http\V1\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Learning\Actions\ReviewHomework;
use Modules\Learning\Actions\SubmitGroupReport;
use Modules\Learning\Actions\SubmitHomework;
use Modules\Learning\Actions\SubmitSessionReport;
use Modules\Learning\Authorization\LearningAccess;
use Modules\Learning\Contracts\LearningQuran;
use Modules\Learning\Http\V1\Resources\LearningPresenter;
use Modules\Learning\Models\Homework;
use Modules\Learning\Models\HomeworkSubmission;
use Modules\Learning\Models\ReportTemplate;
use Modules\Learning\Models\SessionReport;
use Modules\Learning\Queries\ReportFormQuery;
use Modules\Learning\Queries\TeacherStudents;
use Modules\SharedKernel\Time\LocalTimePresenter;

/** The teacher's reports and the homework to mark (mobile app). Every change goes through the same Actions as the screens. */
final class TeacherReportsController
{
    public function __construct(
        private readonly LearningAccess $access,
        private readonly LearningPresenter $present,
        private readonly ReportFormQuery $form,
        private readonly LearningQuran $recitation,
    ) {}

    /**
     * My students.
     *
     * Each running course I teach: the student, where they are on the roadmap (GET /learning/enrollments/{id}/roadmap
     * for all of it), when I last reported, and homework waiting for my mark.
     */
    public function students(Request $request, TeacherStudents $students, LocalTimePresenter $time): JsonResponse
    {
        return response()->json(['data' => array_map(
            fn (array $r) => ['last_report_at' => $time->present($r['last_report_at'])] + $r,
            $students->of((string) $request->user()->getAuthIdentifier()),
        )]);
    }

    public function index(Request $request): JsonResponse
    {
        $teacherId = $request->user()->getAuthIdentifier();
        $reports = SessionReport::query()->where('teacher_id', $teacherId)
            ->where(fn ($q) => $q->whereIn('status', SessionReport::OPEN)->orWhere('submitted_at', '>=', CarbonImmutable::now()->subDays(14)))
            ->orderByRaw("case when status in ('due', 'overdue') then 0 else 1 end")->orderBy('due_at')
            ->limit(100)->get();

        return response()->json(['data' => $reports->map(fn (SessionReport $r) => $this->present->report($r, true))->all()]);
    }

    /**
     * A report to write or correct.
     *
     * The report with today's plan, the lessons to choose from, the homework set from it, the roadmap, and the
     * subject's own questions (`template`, null when it has none); send their answers as `answers` by key.
     * Homework handed in by voice may say what to recite (`homework.expected`: surah, from, to) when
     * `assist.recitation_check`; `expected_suggestion` is the passage of the report's lessons' text, and
     * `mistakes_suggestion` the verses with the words marked in the lesson's shared mushaf.
     */
    public function show(Request $request, string $report, SubmitGroupReport $groups): JsonResponse
    {
        $report = $this->mine($request, $report);
        $items = $this->form->items($report);
        $homework = $report->homework()->with('submissions')->first();

        return response()->json(['data' => $this->present->report($report, true, $items) + [
            'template' => $this->present->template(ReportTemplate::forReport($report)),
            'lesson_options' => collect($this->form->lessonOptions($report))->map(fn ($label, $id) => ['id' => $id, 'label' => $label])->values()->all(),
            'homework' => $homework ? $this->recited($homework) : null,
            'roadmap' => null,
            // Helpers the academy turned on for this report: a check of recited homework against what it asks to recite (homework.expected).
            'assist' => [
                'voice_draft' => false,
                'recitation_check' => $report->status !== 'reviewed' && $this->recitation->recitationOffered(),
            ],
            // What the report's lessons ask to recite, to start homework.expected from (null: none).
            'expected_suggestion' => $report->kind === 'lesson' ? $this->recitation->targetFromLessons(array_column($items, 'node_id')) : null,
            // The verses with the words marked in the lesson's shared mushaf (the surah with the most marks; null: none).
            'mistakes_suggestion' => $report->kind === 'lesson' ? $this->recitation->targetFromMistakes($report->session_id) : null,
            // A group lesson: every student's report in it (send them all as `students` to PUT); null for a one-to-one lesson.
            'group' => SubmitGroupReport::isGroup($report) ? ['students' => $groups->reportsOf($report)->map(fn (SessionReport $r) => [
                'report_id' => $r->id,
                'student_id' => $r->student_id,
                'name' => (string) DB::table('users')->where('id', $r->student_id)->value('name'),
                /** lesson (scores and a note) or absence (a note) */
                'kind' => $r->kind,
                'status' => $r->status,
                'engagement' => $r->engagement,
                'overall' => $r->overall,
                'notes_for_student' => $r->notes_for_student,
                'absence_note' => $r->absence_note,
            ])->values()->all()] : null,
        ]]);
    }

    /**
     * Hand in or correct a report.
     *
     * Answers to the subject's questions go in `answers`, by the field's key (stars 1-5, a number, a choice's key,
     * true or false, a text). A group lesson's report (`group` on GET) goes in once for the whole class: the shared
     * part (items, answers, homework, notes_internal) and `students`, a row per student in it (student_id, and
     * engagement, overall, notes_for_student for a lesson, absence_note for an absence); the homework goes to each.
     */
    public function submit(Request $request, string $report, SubmitSessionReport $submit, SubmitGroupReport $group): JsonResponse
    {
        if ($request->has('students') && SubmitGroupReport::isGroup($own = $this->mine($request, $report))) {
            $request->validate(['students' => ['array', 'min:1', 'max:20'], 'students.*.student_id' => ['required', 'string', 'max:64']]);
            $done = $group->handle($own, (string) $request->user()->getAuthIdentifier(), $request->only(SubmitGroupReport::SHARED), array_values((array) $request->input('students')));

            return response()->json(['data' => $this->present->report($done[0], true, $this->form->items($done[0]))]);
        }
        $report = $submit->handle($this->mine($request, $report), $request->user()->getAuthIdentifier(), $request->only([
            'engagement', 'overall', 'notes_for_student', 'notes_internal', 'absence_note', 'items', 'homework', 'answers',
        ]));

        return response()->json(['data' => $this->present->report($report, true, $this->form->items($report))]);
    }

    public function homework(Request $request): JsonResponse
    {
        $status = in_array($request->query('status'), Homework::STATUSES, true) ? $request->query('status') : 'submitted';
        $homework = Homework::query()->with('submissions')->where('teacher_id', $request->user()->getAuthIdentifier())
            ->where('status', $status)->orderBy('due_at')->limit(100)->get();

        return response()->json(['data' => $homework->map(fn (Homework $h) => $this->recited($h))->all()]);
    }

    public function mark(Request $request, string $homework, ReviewHomework $review): JsonResponse
    {
        $homework = Homework::query()->findOrFail($homework);
        abort_unless($this->access->marksHomework($request->user(), $homework), 403);
        $homework = $review->handle($homework, $request->user()->getAuthIdentifier(), $request->filled('grade') ? (int) $request->input('grade') : null, $request->input('feedback'));

        $homework->load('submissions');

        return response()->json(['data' => $this->recited($homework)]);
    }

    private function mine(Request $request, string $id): SessionReport
    {
        $report = SessionReport::query()->findOrFail($id);
        abort_unless($this->access->writesReport($request->user(), $report), 403);

        return $report;
    }

    /**
     * The homework as LearningPresenter gives it, with what it asks to recite and each recording's check (the
     * Quran module's, for the teacher alone; null: none).
     *
     * @return array<string, mixed>
     */
    private function recited(Homework $h): array
    {
        $presented = $this->present->homework($h);
        $checks = $this->recitation->checks($h->id, $h->expected);
        $presented['expected'] = $this->recitation->presentTarget($h->expected);
        $presented['submissions'] = $h->submissions->map(fn (HomeworkSubmission $s) => [
            ...$this->present->submission($s),
            // The recording's check against what it asks to recite (null: none).
            'check' => $checks[$s->id] ?? null,
        ])->values()->all();

        return $presented;
    }
}

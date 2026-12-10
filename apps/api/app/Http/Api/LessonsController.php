<?php

namespace App\Http\Api;

use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Enums\Role;
use Modules\Learning\Authorization\LearningAccess;
use Modules\SharedKernel\Time\ViewerTimezone;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** The apps' lesson lists: a teacher's week, and a family's upcoming or past lessons for one learner. */
final class LessonsController
{
    public function __construct(private readonly LessonRows $rows) {}

    /**
     * My lessons (a teacher).
     *
     * From a day (default today, on my clock) for a number of days (default 7, at most 31).
     */
    public function teacher(Request $request, ViewerTimezone $viewer): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(Role::Teacher)) {
            throw new AccessDeniedHttpException;
        }
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'days' => ['nullable', 'integer', 'min:1', 'max:31']]);
        $tz = $viewer->effective();
        $from = $request->filled('from') ? CarbonImmutable::parse((string) $request->query('from'), $tz)->startOfDay() : CarbonImmutable::now($tz)->startOfDay();
        $to = $from->addDays((int) $request->query('days', 7));
        $me = (string) $user->getAuthIdentifier();
        $rows = $this->rows->forTeacher($me, $from->utc(), $to->utc());
        $held = array_filter($rows, fn (object $r) => $r->status !== 'cancelled');

        return response()->json([
            'from' => $from->toDateString(),
            'to' => $to->subDay()->toDateString(),
            /** Lessons not cancelled, and their minutes. */
            'count' => count($held),
            'minutes' => (int) array_sum(array_map(fn (object $r) => CarbonImmutable::parse($r->starts_at)->diffInMinutes(CarbonImmutable::parse($r->ends_at)), $held)),
            'data' => array_map(fn (object $r) => $this->rows->present($r, $me, true), $rows),
        ]);
    }

    /**
     * A learner's lessons (the student or their guardian).
     *
     * learner_id: one of GET family/learners (default the first). when=past for lessons already over, newest first.
     */
    public function family(Request $request, LearningAccess $access): JsonResponse
    {
        $request->validate(['learner_id' => ['nullable', 'uuid'], 'when' => ['nullable', 'in:upcoming,past']]);
        $mine = $access->learnersOf($request->user());
        $learner = $request->filled('learner_id') ? (string) $request->query('learner_id') : null;
        if ($learner !== null && ! in_array($learner, $mine, true)) {
            throw new AccessDeniedHttpException;
        }
        $learner ??= collect($mine)->first(fn ($id) => DB::table('session_participants')->where('user_id', $id)->where('role', 'student')->exists()) ?? $mine[0];
        $name = DB::table('users')->where('id', $learner)->value('name');
        $rows = $this->rows->forLearner($learner, $request->query('when') === 'past');

        return response()->json([
            'learner' => ['id' => $learner, 'name' => $name],
            'data' => array_map(fn (object $r) => $this->rows->present($r, (string) $request->user()->getAuthIdentifier(), false), $rows),
            'notices' => [],
        ]);
    }
}

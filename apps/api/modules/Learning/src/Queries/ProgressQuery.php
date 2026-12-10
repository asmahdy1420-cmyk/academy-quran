<?php

namespace Modules\Learning\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Learning\Domain\NodeProgress;

/** The projected progress of an enrollment, and how many lessons a week it has. */
final class ProgressQuery
{
    /** @return array<string, NodeProgress> by lesson id */
    public function states(string $enrollmentId): array
    {
        $at = fn (?string $v) => $v === null ? null : CarbonImmutable::parse($v);

        return DB::table('enrollment_progress')->where('enrollment_id', $enrollmentId)->get()
            ->mapWithKeys(fn (object $r) => [$r->node_id => new NodeProgress(
                $r->node_id, $r->status, (int) $r->times_seen, (int) $r->high_scores, $r->last_score === null ? null : (int) $r->last_score,
                $r->last_outcome, $at($r->first_seen_at), $at($r->mastered_at),
                $r->review_interval_days === null ? null : (int) $r->review_interval_days, $at($r->next_review_at),
            )])
            ->all();
    }

    /** Weekly times in force, else the plan's lessons a week. */
    /** Lessons a week: the course's own (or its group's) lessons on the calendar over the next four weeks, averaged. */
    public function lessonsPerWeek(string $enrollmentId): int
    {
        $from = now();
        $groups = DB::table('group_members')->where('enrollment_id', $enrollmentId)->whereNull('left_on')->pluck('group_id')->all();
        $count = DB::table('sessions')->where('starts_at', '>=', $from)->where('starts_at', '<', $from->copy()->addWeeks(4))
            ->whereNotIn('status', ['cancelled'])
            ->where(fn ($q) => $q->where('enrollment_id', $enrollmentId)->when($groups !== [], fn ($q) => $q->orWhereIn('group_id', $groups)))
            ->count();

        return (int) round($count / 4);
    }

    /** @return object{enrollment_id: string, version_id: string, current_node_id: ?string, mastered_weight: int, total_weight: int, percent: int, pace: ?string, eta_weeks: ?string, last_report_at: ?string}|null */
    public function position(string $enrollmentId): ?object
    {
        return DB::table('enrollment_positions')->where('enrollment_id', $enrollmentId)->first();
    }
}

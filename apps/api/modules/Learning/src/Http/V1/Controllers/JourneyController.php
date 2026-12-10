<?php

namespace Modules\Learning\Http\V1\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Enrollment\Contracts\DTOs\EnrollmentData;
use Modules\Enrollment\Contracts\EnrollmentApi;
use Modules\Learning\Contracts\JourneyQuran;
use Modules\Learning\Queries\RoadmapQuery;
use Modules\People\Contracts\FamilyView;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A learner's journey (lite): their running courses with how far each is,
 * and today's hifz review. The platform's games, stars and chests are not
 * part of this product.
 */
final class JourneyController
{
    public function __construct(private readonly FamilyView $family) {}

    /** The journey of the learner (a guardian names a child with `learner_id`). */
    public function map(Request $request, EnrollmentApi $enrollments, RoadmapQuery $roadmap, JourneyQuran $quran): JsonResponse
    {
        $request->validate(['learner_id' => ['nullable', 'string', 'max:64']]);
        $me = (string) $request->user()?->getAuthIdentifier();
        $asked = $request->query('learner_id');
        $learner = $this->family->learner($me, is_string($asked) && $asked !== '' ? $asked : null)?->id ?? throw new NotFoundHttpException;

        $courses = array_values(array_filter($enrollments->forStudent($learner), fn (EnrollmentData $e) => $e->status->value !== 'ended'));

        return response()->json(['data' => [
            'learner_id' => $learner,
            'stage' => $this->family->stage($learner)->value,
            'viewer' => $me === $learner ? 'self' : 'guardian',
            'courses' => array_map(function (EnrollmentData $e) use ($roadmap) {
                $map = $roadmap->for($e->id);

                return [
                    'enrollment_id' => $e->id,
                    'program' => $map['program']['name'] ?? null,
                    'percent' => $map['percent'] ?? null,
                    'current' => $map['current'] ?? null,
                ];
            }, $courses),
            /** The hifz review today: pages left today, done today and a day's pages; null until the learner has pages on their hifz map. */
            'hifz' => $quran->today($learner),
        ]]);
    }
}

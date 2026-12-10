<?php

namespace Modules\Catalog\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Catalog\Models\Subject;
use Modules\SharedKernel\Plans\AcademyPlan;
use Modules\SharedKernel\Plans\Feature;

/** Adds or renames a subject, and says whether it is the Quran (and on which track). */
final class SaveSubject
{
    public const KINDS = ['general', 'quran'];

    public const QURAN_TRACKS = ['hifz', 'tilawa', 'talqin', 'noorani'];

    public function __construct(private readonly AcademyPlan $plan) {}

    /** $levels and $categories are kept for the platform's signature; this app has none. */
    public function handle(?string $subjectId, string $nameAr, ?string $nameEn, array $levels = [], array $categories = [], ?string $kind = null, ?string $track = null): Subject
    {
        $nameAr = trim($nameAr);
        $nameEn = trim((string) $nameEn) ?: $nameAr;
        $e = 'catalog::subjects.errors.';
        if ($nameAr === '' || mb_strlen($nameAr) > 120 || mb_strlen($nameEn) > 120) {
            throw ValidationException::withMessages(['name_ar' => __($e.'name')]);
        }
        $taken = Subject::query()->when($subjectId, fn ($q, $id) => $q->whereKeyNot($id))
            ->where(fn ($q) => $q->whereRaw('lower(name_ar) = lower(?)', [$nameAr])->orWhereRaw('lower(name_en) = lower(?)', [$nameEn]))
            ->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name_ar' => __($e.'taken', ['name' => $nameAr])]);
        }

        return DB::transaction(function () use ($subjectId, $nameAr, $nameEn, $kind, $track) {
            $subject = $subjectId === null ? new Subject : Subject::query()->lockForUpdate()->findOrFail($subjectId);
            $subject->fill(['name_ar' => $nameAr, 'name_en' => $nameEn] + $this->kind($subject, $kind, $track))->save();

            return $subject;
        });
    }

    /** @return array<string, ?string> */
    private function kind(Subject $subject, ?string $kind, ?string $track): array
    {
        $e = 'catalog::subjects.errors.';
        if ($kind === null) {
            return [];
        }
        if (! in_array($kind, self::KINDS, true)) {
            throw ValidationException::withMessages(['kind' => __($e.'kind')]);
        }
        if ($kind === 'general') {
            return ['kind' => 'general', 'quran_track' => null];
        }
        $track = $track ?: ($subject->quran_track ?? 'hifz');
        if (! in_array($track, self::QURAN_TRACKS, true)) {
            throw ValidationException::withMessages(['quran_track' => __($e.'quran_track')]);
        }
        $already = $subject->exists && $subject->kind === 'quran' && $subject->quran_track === $track;
        if (! $already && ! $this->plan->has(Feature::Quran)) {
            throw ValidationException::withMessages(['kind' => __($e.'quran_off')]);
        }

        return ['kind' => 'quran', 'quran_track' => $track];
    }
}

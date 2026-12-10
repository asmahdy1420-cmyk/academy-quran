<?php

namespace Modules\People;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\People\Contracts\DTOs\StudentProfileData;
use Modules\People\Contracts\LearnerStage;
use Modules\People\Contracts\PeopleApi;
use Modules\People\Models\GuardianStudent;

final class PeopleService implements PeopleApi
{
    public function linkGuardian(string $guardianId, string $studentId, string $relationship = 'parent', bool $isPrimary = true, bool $askConsent = true): void
    {
        GuardianStudent::query()->updateOrCreate(
            ['guardian_id' => $guardianId, 'student_id' => $studentId],
            ['relationship' => $relationship, 'is_primary' => $isPrimary, 'receives_reports' => true],
        );
    }

    public function guardiansOf(string $studentId, bool $reportsOnly = false): array
    {
        return GuardianStudent::query()->where('student_id', $studentId)->when($reportsOnly, fn ($q) => $q->where('receives_reports', true))
            ->orderByDesc('is_primary')->pluck('guardian_id')->map(fn ($id) => (string) $id)->all();
    }

    public function studentsOf(string $guardianId): array
    {
        return GuardianStudent::query()->where('guardian_id', $guardianId)->orderByDesc('is_primary')
            ->pluck('student_id')->map(fn ($id) => (string) $id)->all();
    }

    public function saveStudentProfile(string $studentId, ?CarbonImmutable $birthDate, ?LearnerStage $stage): void
    {
        DB::table('student_profiles')->updateOrInsert(['user_id' => $studentId], [
            'birth_date' => $birthDate?->toDateString(), 'stage' => $stage?->value, 'updated_at' => now(), 'created_at' => now(),
        ]);
    }

    public function studentProfile(string $studentId, ?CarbonImmutable $today = null): StudentProfileData
    {
        $row = DB::table('student_profiles')->where('user_id', $studentId)->first(['birth_date', 'stage']);
        $born = $row?->birth_date ? CarbonImmutable::parse($row->birth_date) : null;
        $age = $born === null ? null : (int) $born->diffInYears($today ?? CarbonImmutable::today());
        $chosen = $row?->stage !== null ? LearnerStage::tryFrom((string) $row->stage) : null;

        return new StudentProfileData($studentId, $born, $chosen, $chosen ?? LearnerStage::forAge($age), $age);
    }

    public function stages(array $studentIds, ?CarbonImmutable $today = null): array
    {
        $stages = [];
        foreach (array_unique($studentIds) as $id) {
            $stages[$id] = $this->studentProfile($id, $today)->stage;
        }

        return $stages;
    }

    public function isMinor(string $studentId): bool
    {
        $age = $this->studentProfile($studentId)->age;

        return $age !== null && $age < 18;
    }
}

<?php

namespace Modules\People\Contracts;

use Carbon\CarbonImmutable;
use Modules\People\Contracts\DTOs\StudentProfileData;

/** Students, their guardians and their ages (lite: the platform's PeopleApi, only what this app uses). */
interface PeopleApi
{
    public function linkGuardian(string $guardianId, string $studentId, string $relationship = 'parent', bool $isPrimary = true, bool $askConsent = true): void;

    /** @return list<string> */
    public function guardiansOf(string $studentId, bool $reportsOnly = false): array;

    /** @return list<string> */
    public function studentsOf(string $guardianId): array;

    public function saveStudentProfile(string $studentId, ?CarbonImmutable $birthDate, ?LearnerStage $stage): void;

    public function studentProfile(string $studentId, ?CarbonImmutable $today = null): StudentProfileData;

    /** @param list<string> $studentIds @return array<string, LearnerStage> */
    public function stages(array $studentIds, ?CarbonImmutable $today = null): array;

    public function isMinor(string $studentId): bool;
}

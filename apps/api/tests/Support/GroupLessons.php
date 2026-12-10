<?php

namespace Tests\Support;

use Carbon\CarbonImmutable;
use Modules\Catalog\Contracts\CatalogApi;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\People\Contracts\PeopleApi;
use Modules\Scheduling\Actions\Groups\CreateGroup;
use Modules\Scheduling\Actions\Groups\JoinGroup;
use Modules\Scheduling\Contracts\DTOs\GroupJoined;
use Modules\Scheduling\Contracts\DTOs\NewGroup;
use Modules\Scheduling\Domain\Models\LessonGroup;

/**
 * Monday 5 October 2026, 10:00 in Cairo: a Cairo teacher's groups (halaqat)
 * of the Quran, meeting on Tuesdays and Saturdays at 18:00 Cairo for 30
 * minutes, and adult students whose guardian follows them.
 */
trait GroupLessons
{
    protected function setUpGroups(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-05 07:00', 'UTC'));
        $this->academy = $this->actAsTenant($this->createAcademy(['slug' => 'noor']));
        $this->quran = app(CatalogApi::class)->createSubject('قرآن', 'Quran');
        $this->admin = User::factory()->withRole(Role::Admin)->create();
        $this->teacher = User::factory()->withRole(Role::Teacher)->create(['timezone' => 'Africa/Cairo']);
        $this->payer = User::factory()->withRole(Role::Guardian)->create();
    }

    protected function student(string $born = '2004-05-01', string $timezone = 'Europe/London'): User
    {
        $student = User::factory()->withRole(Role::Student)->create(['timezone' => $timezone]);
        app(PeopleApi::class)->saveStudentProfile($student->id, CarbonImmutable::parse($born), null);
        app(PeopleApi::class)->linkGuardian($this->payer->id, $student->id);

        return $student;
    }

    protected function group(?int $capacity = 3, ?string $teacherId = null): LessonGroup
    {
        return app(CreateGroup::class)->handle(new NewGroup(
            teacherId: $teacherId ?? $this->teacher->id,
            subjectId: $this->quran,
            sessionMinutes: 30,
            times: [['weekday' => 2, 'start' => '18:00'], ['weekday' => 6, 'start' => '18:00']],
            capacity: $capacity,
        ), $this->admin->id);
    }

    protected function join(LessonGroup $group, User $student): GroupJoined
    {
        return app(JoinGroup::class)->handle($group->id, $student->id, $this->admin->id);
    }
}
